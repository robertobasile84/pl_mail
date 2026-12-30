<?php

declare(strict_types=1);

namespace App\Tests\Service\Imap;

use App\Domain\Enum\Mail\LabelRole;
use App\Entity\Mail\Mailbox;
use App\Entity\Mail\Message;
use App\Infrastructure\ImapClient\ImapSession;
use App\Infrastructure\Messaging\Handler\ApplyImapFlagsHandler;
use App\Infrastructure\Messaging\Message\ApplyImapFlagsMessage;
use App\Service\Imap\MailboxSyncer;
use App\Service\Imap\MessageSyncer;
use App\Service\Imap\VanishedMessageReconciler;
use App\Service\Mail\ThreadStatusUpdater;
use App\Tests\Infrastructure\ImapClient\UsesDovecot;
use App\Tests\Support\Mail\SeedsMarkerFixtures;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * Archiving or deleting mail another client has just moved into the inbox.
 *
 * A move elsewhere reaches plMail in two halves: the inbox is read every
 * minute, so the new copy turns up at once, while the copy it left behind goes
 * with the old folder's next full listing, up to a quarter of an hour later
 * (VanishedMessageReconciler). In between the email has two locations, one of
 * which the server no longer has.
 *
 * Every step is the real one, against the test stack's Dovecot: the folders
 * are found by the folder sync, the other client is a second session, and the
 * job the button queues is run by its handler.
 */
final class FilingMailMovedElsewhereTest extends KernelTestCase
{
    use SeedsMarkerFixtures;
    use UsesDovecot;

    private Connection $connection;

    /** The other client: the same mailbox, another session. */
    private ImapSession $server;

    protected function setUp(): void
    {
        self::bootKernel();

        $user         = 'filing-' . bin2hex(random_bytes(6));
        $this->server = $this->dovecotSession(user: $user);

        foreach (['Junk', 'Archive', 'Trash'] as $folder) {
            $this->server->create($folder);
        }

        $this->em         = static::getContainer()->get(EntityManagerInterface::class);
        $this->connection = static::getContainer()->get(Connection::class);
        $this->connection->beginTransaction();

        $this->user    = $this->seedUser();
        $this->account = $this->seedAccount();

        $this->account->imapHost       = (string) getenv('IMAP_TEST_HOST');
        $this->account->imapPort       = 31143;
        $this->account->imapEncryption = null;
        $this->account->username       = $user;
        $this->account->password       = (string) getenv('IMAP_TEST_PASSWORD');
        $this->em->flush();

        static::getContainer()->get(MailboxSyncer::class)->syncForAccount($this->account);

        // Imported already, so a sync reads a folder from its first UID.
        foreach ($this->em->getRepository(Mailbox::class)->findBy(['account' => $this->account]) as $mailbox) {
            $mailbox->importFloorUid = 0;
        }

        $this->em->flush();
    }

    protected function tearDown(): void
    {
        if (isset($this->server)) {
            $this->server->logout();
        }

        if (isset($this->connection) && true === $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    /** @return iterable<string, array{string, string, string}> action, folder the mail is moved out of, folder it belongs in after */
    public static function filings(): iterable
    {
        yield 'archived after "not spam" elsewhere'               => ['archive', 'Junk', 'Archive'];
        yield 'deleted after "not spam" elsewhere'                => ['trash', 'Junk', 'Trash'];
        yield 'archived again after a move out of the archive'    => ['archive', 'Archive', 'Archive'];
        yield 'deleted again after a move out of the bin'         => ['trash', 'Trash', 'Trash'];
    }

    /** The old folder has not been listed again: both locations are on record. */
    #[DataProvider('filings')]
    public function testFiledBeforeTheOldFolderIsListedAgain(string $action, string $from, string $to): void
    {
        $this->mailMovedToTheInboxElsewhere($from);

        self::assertCount(2, $this->message()->locations, 'the copy that has gone is still on record');

        $this->file($action);

        $this->assertFiledIn($to);
    }

    /** The control: the same steps once the old folder has been listed. */
    #[DataProvider('filings')]
    public function testFiledAfterTheOldFolderIsListedAgain(string $action, string $from, string $to): void
    {
        $this->mailMovedToTheInboxElsewhere($from);
        $this->sweep($from);

        self::assertCount(1, $this->message()->locations);

        $this->file($action);

        $this->assertFiledIn($to);
    }

    /**
     * Out of the inbox and back before either folder is listed again: two of
     * the locations are in the inbox, and only the later UID is still there.
     */
    #[TestWith(['archive', 'Archive'])]
    #[TestWith(['trash', 'Trash'])]
    public function testFiledAfterLeavingTheInboxAndComingBack(string $action, string $to): void
    {
        foreach (['INBOX', 'Junk'] as $folder) {
            $this->server->append($folder, $this->mail('neighbour'));
        }

        $uid = $this->server->append('INBOX', $this->mail('moved'));
        $this->sync('INBOX');

        $this->server->uidMove('INBOX', (string) $uid, 'Junk');
        $this->sync('Junk');

        $moved = $this->server->uidSearchHeader('Junk', 'Message-ID', 'moved@example.test');
        self::assertCount(1, $moved);
        $this->server->uidMove('Junk', (string) reset($moved), 'INBOX');
        $this->sync('INBOX');

        self::assertCount(3, $this->message()->locations, 'both copies that have gone are still on record');

        $this->file($action);

        $this->assertFiledIn($to);
    }

    // ---------------------------------------------------------------- helpers

    private function mailMovedToTheInboxElsewhere(string $from): void
    {
        $uid = $this->server->append($from, $this->mail('moved'));
        // Neighbours, so no folder lists empty once the mail has left it.
        $this->server->append($from, $this->mail('neighbour'));
        $this->sync($from);
        $this->sync('INBOX');

        $this->server->uidMove($from, (string) $uid, 'INBOX');
        $this->sync('INBOX');

        self::assertContains(LabelRole::Inbox, $this->roles(), 'plMail shows it in the inbox');
    }

    /** The button, and then the worker. */
    private function file(string $action): void
    {
        static::getContainer()->get(ThreadStatusUpdater::class)->{$action}([$this->message()]);

        $transport = static::getContainer()->get('messenger.transport.export');
        self::assertInstanceOf(InMemoryTransport::class, $transport);

        $handler = static::getContainer()->get(ApplyImapFlagsHandler::class);

        foreach ($transport->getSent() as $envelope) {
            if ($envelope->getMessage() instanceof ApplyImapFlagsMessage) {
                $handler($envelope->getMessage());
            }
        }

        $this->em->flush();
        $this->em->clear();

        // The next poll, and the next full listings: nothing left in flight.
        foreach (['INBOX', 'Junk', 'Archive', 'Trash'] as $folder) {
            $this->sync($folder);
            $this->sweep($folder);
        }
    }

    private function assertFiledIn(string $folder): void
    {
        self::assertNotContains(LabelRole::Inbox, $this->roles(), 'plMail no longer shows it in the inbox');
        self::assertSame([$folder], $this->foldersOnTheServer(), 'and neither does the server');
        self::assertSame([$folder], array_map(
            static fn ($location): string => (string) $location->mailbox->fullPath,
            $this->message()->locations->getValues(),
        ));
    }

    /** @return list<string> */
    private function foldersOnTheServer(): array
    {
        return array_values(array_filter(
            ['INBOX', 'Junk', 'Archive', 'Trash'],
            fn (string $folder): bool => [] !== $this->server->uidSearchHeader($folder, 'Message-ID', 'moved@example.test'),
        ));
    }

    /** @return list<LabelRole> */
    private function roles(): array
    {
        $roles = [];

        foreach ($this->message()->labels as $label) {
            if (null !== $label->role) {
                $roles[] = $label->role;
            }
        }

        return $roles;
    }

    private function sync(string $folder): void
    {
        static::getContainer()->get(MessageSyncer::class)->syncMailbox($this->folder($folder), $this->server);
        $this->em->clear();
    }

    private function sweep(string $folder): void
    {
        $mailbox          = $this->folder($folder);
        $mailbox->sweptAt = null;

        static::getContainer()->get(VanishedMessageReconciler::class)->sweep($mailbox, $this->server);
        $this->em->flush();
        $this->em->clear();
    }

    private function folder(string $path): Mailbox
    {
        $mailbox = $this->em->getRepository(Mailbox::class)->findOneBy(['account' => $this->account->id, 'fullPath' => $path]);
        self::assertInstanceOf(Mailbox::class, $mailbox);

        return $mailbox;
    }

    private function message(): Message
    {
        $messages = $this->em->getRepository(Message::class)->findBy(['account' => $this->account->id, 'messageId' => 'moved@example.test']);
        self::assertCount(1, $messages);

        return $messages[0];
    }

    private function mail(string $name): string
    {
        return "From: Sender <sender@example.test>\r\n"
            . "To: {$this->account->email}\r\n"
            . "Subject: Mail {$name}\r\n"
            . "Date: Mon, 21 Sep 2026 10:00:00 +0200\r\n"
            . "Message-ID: <{$name}@example.test>\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=utf-8\r\n"
            . "\r\n"
            . "The {$name} mail.\r\n";
    }
}
