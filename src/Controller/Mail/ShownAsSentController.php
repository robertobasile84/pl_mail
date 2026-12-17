<?php

declare(strict_types=1);

namespace App\Controller\Mail;

use App\Controller\ChecksCsrf;
use App\Controller\RendersTurboStreams;
use App\Entity\Mail\Message;
use App\Entity\User\User;
use App\Security\Voter\OwnershipVoter;
use App\Service\Mail\ShownAsSent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * "Always show … as sent" above a message on a dark reading pane, and its way
 * back (ShownAsSent). The address and the domain come off the message, never
 * off the request, so a button can only ever name the sender being read. Each
 * answers with the body redrawn, which the frame then starts as sent or not.
 */
#[IsGranted('ROLE_USER')]
final class ShownAsSentController extends AbstractController
{
    use ChecksCsrf;
    use RendersTurboStreams;

    public function __construct(
        private readonly ShownAsSent $shownAsSent,
    ) {}

    #[Route('/mail/as-sent/remember/{id}', name: 'app_mail_as_sent_remember', methods: ['POST'])]
    public function remember(Request $request, Message $message): Response
    {
        $user = $this->assertOwned($message);
        $this->assertCsrf($request, 'as-sent-remember' . $message->id);

        $this->shownAsSent->add($user, $message->fromAddress);

        return $this->redrawn($message);
    }

    #[Route('/mail/as-sent/remember-domain/{id}', name: 'app_mail_as_sent_remember_domain', methods: ['POST'])]
    public function rememberDomain(Request $request, Message $message): Response
    {
        $user = $this->assertOwned($message);
        $this->assertCsrf($request, 'as-sent-remember-domain' . $message->id);

        $this->shownAsSent->addDomain($user, $message->fromAddress);

        return $this->redrawn($message);
    }

    #[Route('/mail/as-sent/forget/{id}', name: 'app_mail_as_sent_forget', methods: ['POST'])]
    public function forget(Request $request, Message $message): Response
    {
        $user = $this->assertOwned($message);
        $this->assertCsrf($request, 'as-sent-forget' . $message->id);

        $this->shownAsSent->forget($user, $message->fromAddress);

        return $this->redrawn($message);
    }

    private function redrawn(Message $message): Response
    {
        return $this->renderTurboStream('mail/_message_body.stream.html.twig', [
            'message' => $message,
        ]);
    }

    private function assertOwned(Message $message): User
    {
        $this->denyAccessUnlessGranted(OwnershipVoter::OWN, $message);

        $user = $this->getUser();

        if (false === $user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
