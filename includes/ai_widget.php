<div id="imsAi" class="ims-ai" data-endpoint="/ims/api/chat.php" data-csrf="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <button type="button" id="imsAiToggle" class="ims-ai-fab" aria-label="Open IMS Assistant" aria-expanded="false" aria-controls="imsAiPanel">
        <i class="fa fa-robot" aria-hidden="true"></i>
        <span class="ims-ai-fab-label">IMS Assistant</span>
    </button>
    <section id="imsAiPanel" class="ims-ai-panel" role="dialog" aria-modal="false" aria-labelledby="imsAiTitle" hidden>
        <header class="ims-ai-head">
            <div class="ims-ai-head-main">
                <span class="ims-ai-avatar" aria-hidden="true"><i class="fa fa-robot"></i></span>
                <div>
                    <h2 id="imsAiTitle" class="ims-ai-title">IMS Assistant</h2>
                    <p class="ims-ai-subtitle">Participants, courses and registrations</p>
                </div>
            </div>
            <button type="button" id="imsAiClose" class="ims-ai-icon-btn" aria-label="Close IMS Assistant">
                <i class="fa fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div id="imsAiMessages" class="ims-ai-messages" role="log" aria-live="polite" aria-relevant="additions"></div>
        <form id="imsAiForm" class="ims-ai-form" autocomplete="off">
            <label class="ims-ai-sr-only" for="imsAiInput">Message IMS Assistant</label>
            <textarea id="imsAiInput" class="ims-ai-input" rows="1" maxlength="500" placeholder="Ask about a participant, course or registration..." required></textarea>
            <button type="submit" id="imsAiSend" class="ims-ai-send" aria-label="Send message">
                <i class="fa fa-paper-plane" aria-hidden="true"></i>
            </button>
        </form>
        <p class="ims-ai-footnote">Changes are only saved after you confirm. IC numbers stay masked.</p>
    </section>
</div>
