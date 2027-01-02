import type { Page } from "@playwright/test";
import { test, expect } from "./support/test";
import { ajaxPost, consoleCommand, consoleOutput, login, seedUser } from "./support/config";

/**
 * Text copied in a dark app, pasted into a mail written in a dark theme, can be
 * read by whoever gets it on white.
 *
 * compose-paste.spec.ts hands the editor a paste event. Here the clipboard, the
 * keys, the draft and the mail that leaves are the real ones, since white text
 * looks right on the writer's screen all the way to Send.
 */
test.use({ storageState: { cookies: [], origins: [] } });

test.setTimeout(120_000);

const PASSWORD = "a-password-for-pasting";
const DOCK = "#compose_dock";
const EDITOR = `${DOCK} [data-compose--compose-toolbar-target="editor"]`;

/** What is put on the clipboard as it is, the way an app outside the browser does. */
const APPS: Record<string, string> = {
    "text editor":
        '<html><head><style>p.p1 {margin: 0; font: 13px Helvetica; color: #ffffff} span.s1 {color: #dfdfdf}</style></head>'
        + '<body><p class="p1">One line</p><p class="p1"><span class="s1">From a text editor</span></p></body></html>',
    "word processor":
        '<html><body><!--StartFragment--><p class=MsoNormal style="color:white;mso-themecolor:background1">One line</p>'
        + '<p class=MsoNormal><span style="color:#F2F2F2">From a word processor</span></p><!--EndFragment--></body></html>',
    "chat":
        '<meta charset="utf-8"><div style="color: rgba(232, 232, 232, 0.9); font-size: 15px">One line</div>'
        + '<ul style="color: rgb(209, 210, 211)"><li>From a chat</li></ul>',
    "old mail program": '<font color="#ffffff">One line</font><br><font color="#eeeeee">From an old mail program</font>',
    "code editor":
        '<div style="color: #d4d4d4; background-color: #1e1e1e; font-family: monospace"><div>One line</div>'
        + '<div><span style="color: #569cd6">From</span> a code editor</div></div>',
    "new website":
        '<p style="color: oklch(0.985 0 0)">One line</p><p style="color: lab(98 0 0)">Another</p>'
        + '<p style="color: color(srgb 0.95 0.95 0.95)">From a new website</p>',
    "tinted row":
        '<p style="background-color: rgba(255, 255, 255, 0.08); color: #ffffff">One line</p>'
        + '<p><span style="background-color: #f8f8f8; color: #eeeeee">From a tinted row</span></p>',
};

test.describe("text copied in the dark", () => {
    test("is readable in the mail that goes out", async ({ page }) => {
        const email = await person(page);
        const subject = `Pasted ${Date.now()}`;
        const editor = page.locator(EDITOR);

        await compose(page, subject);
        await copySelection(
            page,
            '<body style="background: #202124; color: #e8eaed; font: 14px Arial"><p>One line</p>'
            + '<ol><li>Selected on a dark page</li></ol></body>',
        );
        await editor.press("Control+v");
        await expect(editor).toContainText("Selected on a dark page");

        for (const [app, clipboard] of Object.entries(APPS)) {
            await copyAs(page, clipboard);
            await editor.press("Control+End");
            await editor.press("Enter");
            await editor.press("Control+v");
            await expect(editor, app).toContainText(new RegExp(`From an? ${app}`));
        }

        const html = await send(page, email, subject);

        await readableOnWhite(page, html, ["Selected on a dark page", "From a text editor", "From a tinted row"]);
    });

    test("one undo takes the paste back and one redo brings it again, still readable", async ({ page }) => {
        await person(page);
        await copyAs(page, APPS.chat);
        await compose(page, "Undone");

        const editor = page.locator(EDITOR);
        const before = await editor.innerText();

        await editor.press("Control+v");
        await expect(editor).toContainText("From a chat");
        await editor.press("Control+z");
        await expect(editor).not.toContainText("One line");
        expect((await editor.innerText()).trim()).toBe(before.trim());

        await editor.press("Control+Shift+z");
        await expect(editor).toContainText("From a chat");
        await readableOnWhite(page, await editor.innerHTML(), ["One line", "From a chat"]);
    });
});

/** A signed-in person who can send, writing in the dark theme. */
async function person(page: Page): Promise<string> {
    const email = `paster-${Date.now()}-${Math.floor(Math.random() * 1e6)}@plmail.test`;

    seedUser({ email, password: PASSWORD });
    consoleCommand(`app:test:seed-mail --email=${email} --sendable`);
    await page.context().grantPermissions(["clipboard-read", "clipboard-write"]);
    await login(page, email, PASSWORD);

    const response = await ajaxPost(page, "/settings/appearance", { theme: "dark" });

    expect(response.ok()).toBe(true);

    return email;
}

async function copySelection(page: Page, html: string): Promise<void> {
    const source = await page.context().newPage();

    await source.setContent(html);
    await source.bringToFront();
    await source.keyboard.press("Control+a");
    await source.keyboard.press("Control+c");
    await source.close();
    await page.bringToFront();
}

async function copyAs(page: Page, clipboard: string): Promise<void> {
    const source = await page.context().newPage();

    await source.setContent("<p>source</p>");
    await source.evaluate((html) => document.addEventListener("copy", (event) => {
        event.clipboardData?.setData("text/html", html);
        event.clipboardData?.setData("text/plain", "only the plain text was pasted");
        event.preventDefault();
    }), clipboard);
    await source.bringToFront();
    await source.keyboard.press("Control+a");
    await source.keyboard.press("Control+c");
    await source.close();
    await page.bringToFront();
}

async function compose(page: Page, subject: string): Promise<void> {
    await page.goto("/mail/inbox");
    await page.getByRole("link", { name: "Compose" }).first().click();

    const to = page.locator(`${DOCK} [data-compose--compose-target='toField'] .ts-control input`).first();

    await to.fill("friend@example.test");
    await to.press("Enter");
    await page.locator(`${DOCK} [data-compose--compose-target="subject"]`).fill(subject);
    await page.locator(EDITOR).click();
}

/** Send, let the cancel window pass, run the send job, and hand back the HTML that left. */
async function send(page: Page, email: string, subject: string): Promise<string> {
    await page.locator(`${DOCK} [data-compose-send-pill="bar"] [data-compose--compose-target="sendBtn"]`).click();
    await expect(page.locator(`${DOCK} .compose-window`)).toHaveCount(0, { timeout: 15000 });
    await page.waitForTimeout(9000);

    return htmlPart(consoleOutput(`app:test:finish-send --email=${email} --subject="${subject}"`));
}

function htmlPart(wire: string): string {
    const start = wire.search(/Content-Type: text\/html/i);

    expect(start, "an HTML part").toBeGreaterThan(-1);

    const rest = wire.slice(start);
    const headersEnd = rest.search(/\r?\n\r?\n/);
    const body = rest.slice(headersEnd).replace(/^\s+/, "").split(/\r?\n--/)[0];

    if (/base64/i.test(rest.slice(0, headersEnd))) {
        return Buffer.from(body.replace(/\s+/g, ""), "base64").toString("utf8");
    }

    return Buffer.from(
        body.replace(/=\r?\n/g, "").replace(/=([0-9A-F]{2})/g, (_, hex) => String.fromCharCode(parseInt(hex, 16))),
        "latin1",
    ).toString("utf8");
}

/** Every word of it, drawn on a white page, against whatever is painted behind it. */
async function readableOnWhite(page: Page, html: string, texts: string[]): Promise<void> {
    const reader = await page.context().newPage();

    await reader.setContent(html);

    for (const text of texts) {
        await expect(reader.locator("body")).toContainText(text);
    }

    const faint = await reader.evaluate(() => {
        const context = document.createElement("canvas").getContext("2d", { willReadFrequently: true }) as CanvasRenderingContext2D;
        // Painted over each other, so a translucent colour counts as it looks.
        const painted = (colors: string[]): number => {
            context.fillStyle = "#ffffff";
            context.fillRect(0, 0, 1, 1);
            colors.forEach((color) => {
                context.fillStyle = color;
                context.fillRect(0, 0, 1, 1);
            });

            const [r, g, b] = [...context.getImageData(0, 0, 1, 1).data].map((channel) => {
                const value = channel / 255;

                return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
            });

            return 0.2126 * r + 0.7152 * g + 0.0722 * b;
        };
        const found: string[] = [];
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);

        while (walker.nextNode()) {
            const text = walker.currentNode.textContent?.trim() ?? "";
            const parent = walker.currentNode.parentElement as Element;

            if ("" === text) {
                continue;
            }

            const behind: string[] = [];

            for (let node: Element | null = parent; null !== node; node = node.parentElement) {
                behind.unshift(getComputedStyle(node).backgroundColor);
            }

            const sheet = painted(behind);
            const ink = painted([...behind, getComputedStyle(parent).color]);
            const contrast = (Math.max(sheet, ink) + 0.05) / (Math.min(sheet, ink) + 0.05);

            if (contrast < 4.5) {
                found.push(`${text} (${contrast.toFixed(1)}:1, ${getComputedStyle(parent).color})`);
            }
        }

        return found;
    });

    expect(faint, html).toEqual([]);
    await reader.close();
}
