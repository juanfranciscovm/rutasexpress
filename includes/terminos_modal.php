<?php
declare(strict_types=1);

if (!function_exists('re_terminos_inline_md')) {
    function re_terminos_inline_md(string $text): string
    {
        $safe = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $safe = preg_replace('/`([^`]+)`/', '<code>$1</code>', $safe) ?? $safe;
        $safe = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $safe) ?? $safe;
        $safe = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $safe) ?? $safe;
        return $safe;
    }
}

if (!function_exists('re_render_terminos_html')) {
    function re_render_terminos_html(string $mdPath): string
    {
        if (!is_file($mdPath)) {
            return '<p>No se encontró el documento de Términos y Condiciones.</p>';
        }
        $lines = file($mdPath, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            return '<p>No se pudo leer el documento de Términos y Condiciones.</p>';
        }

        $html = ['<article class="re-terms-doc">'];
        $inSection = false;
        $listType = ''; // 'ul' | 'ol' | ''
        $inQuote = false;

        $closeList = static function () use (&$html, &$listType): void {
            if ($listType !== '') {
                $html[] = "</{$listType}>";
                $listType = '';
            }
        };
        $closeQuote = static function () use (&$html, &$inQuote): void {
            if ($inQuote) {
                $html[] = '</blockquote>';
                $inQuote = false;
            }
        };

        foreach ($lines as $raw) {
            $line = rtrim($raw);
            $trimmed = trim($line);

            if ($trimmed === '') {
                $closeList();
                $closeQuote();
                continue;
            }

            if ($trimmed === '---') {
                $closeList();
                $closeQuote();
                $html[] = '<hr>';
                continue;
            }

            if (str_starts_with($trimmed, '# ')) {
                $closeList();
                $closeQuote();
                if ($inSection) {
                    $html[] = '</section>';
                    $inSection = false;
                }
                $html[] = '<h3>' . re_terminos_inline_md(substr($trimmed, 2)) . '</h3>';
                continue;
            }

            if (str_starts_with($trimmed, '## ')) {
                $closeList();
                $closeQuote();
                if ($inSection) {
                    $html[] = '</section>';
                }
                $html[] = '<section class="re-terms-clause">';
                $inSection = true;
                $html[] = '<h4>' . re_terminos_inline_md(substr($trimmed, 3)) . '</h4>';
                continue;
            }

            if (str_starts_with($trimmed, '### ')) {
                $closeList();
                $closeQuote();
                $html[] = '<h5>' . re_terminos_inline_md(substr($trimmed, 4)) . '</h5>';
                continue;
            }

            if (str_starts_with($trimmed, '> ')) {
                $closeList();
                if (!$inQuote) {
                    $html[] = '<blockquote>';
                    $inQuote = true;
                }
                $html[] = '<p>' . re_terminos_inline_md(substr($trimmed, 2)) . '</p>';
                continue;
            }

            $closeQuote();

            if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m)) {
                if ($listType !== 'ul') {
                    $closeList();
                    $html[] = '<ul>';
                    $listType = 'ul';
                }
                $html[] = '<li>' . re_terminos_inline_md($m[1]) . '</li>';
                continue;
            }

            if (preg_match('/^(?:[a-z]\)|\d+\.)\s+(.+)$/i', $trimmed, $m)) {
                if ($listType !== 'ol') {
                    $closeList();
                    $html[] = '<ol>';
                    $listType = 'ol';
                }
                $html[] = '<li>' . re_terminos_inline_md($m[1]) . '</li>';
                continue;
            }

            $closeList();
            $html[] = '<p>' . re_terminos_inline_md($trimmed) . '</p>';
        }

        $closeList();
        $closeQuote();
        if ($inSection) {
            $html[] = '</section>';
        }
        $html[] = '</article>';

        return implode("\n", $html);
    }
}

$terminosDocPath = __DIR__ . '/../docs/terminos_y_condiciones.md';
?>
<style>
.re-terms-link {
    background: none;
    border: none;
    padding: 0;
    margin: 0;
    font: inherit;
    font-weight: 700;
    color: var(--re-link-accent, #0F6FB4);
    text-decoration: underline;
    text-underline-offset: 2px;
    cursor: pointer;
}
.re-terms-link:hover {
    color: var(--re-orange, #EC732B);
}
.re-terms-link:focus-visible {
    outline: 2px solid var(--re-blue, #1877BE);
    outline-offset: 2px;
    border-radius: 4px;
}

.re-terms-backdrop {
    position: fixed;
    inset: 0;
    z-index: 2000;
    background: rgba(15, 23, 42, 0.62);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.re-terms-backdrop[hidden] {
    display: none;
}

.re-terms-modal {
    --tm-bg: #FFFFFF;
    --tm-subtle: #F8FAFC;
    --tm-border: #E2E8F0;
    --tm-heading: #0A0D12;
    --tm-body: #334155;
    --tm-muted: #64748B;
    --tm-code-bg: #EEF2F7;

    width: 100%;
    max-width: 800px;
    max-height: 85vh;
    background: var(--tm-bg);
    color: var(--tm-body);
    border: 1px solid var(--tm-border);
    border-radius: 18px;
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.30);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    font-family: var(--re-font, 'Alexandria', sans-serif);
}

html[data-theme="dark"] .re-terms-modal {
    --tm-bg: #1C2027;
    --tm-subtle: #252B34;
    --tm-border: #2E3542;
    --tm-heading: #F0F4F8;
    --tm-body: #CBD5E1;
    --tm-muted: #9CA8B8;
    --tm-code-bg: #2A313D;
}

.re-terms-modal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 24px;
    background: var(--tm-subtle);
    border-bottom: 1px solid var(--tm-border);
    flex-shrink: 0;
}
.re-terms-modal-head h2 {
    margin: 0;
    font-size: 1.12rem;
    font-weight: 700;
    color: var(--tm-heading);
    line-height: 1.3;
}
.re-terms-close {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    border: 1px solid var(--tm-border);
    background: var(--tm-bg);
    color: var(--tm-heading);
    font-size: 1.35rem;
    line-height: 1;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.re-terms-close:hover {
    border-color: var(--re-orange, #EC732B);
    color: var(--re-orange, #EC732B);
}

.re-terms-modal-body {
    padding: 22px 26px;
    overflow-y: auto;
    line-height: 1.65;
    font-size: 0.91rem;
    color: var(--tm-body);
}

.re-terms-doc h3 {
    margin: 0 0 10px;
    font-size: 1.04rem;
    font-weight: 700;
    color: var(--tm-heading);
}
.re-terms-doc h4 {
    margin: 0 0 10px;
    font-size: 0.98rem;
    font-weight: 700;
    color: var(--re-blue, #1877BE);
}
html[data-theme="dark"] .re-terms-doc h4 {
    color: var(--re-cyan, #19B5D8);
}
.re-terms-doc h5 {
    margin: 14px 0 6px;
    font-size: 0.9rem;
    font-weight: 700;
    color: var(--tm-heading);
}
.re-terms-clause {
    padding: 14px 0;
}
.re-terms-doc p {
    margin: 0 0 10px;
}
.re-terms-doc ul,
.re-terms-doc ol {
    margin: 6px 0 12px 20px;
    padding: 0;
}
.re-terms-doc li {
    margin-bottom: 6px;
}
.re-terms-doc hr {
    border: none;
    border-top: 1px solid var(--tm-border);
    margin: 14px 0;
}
.re-terms-doc blockquote {
    margin: 8px 0 12px;
    padding: 10px 14px;
    background: var(--tm-subtle);
    border-left: 3px solid var(--re-orange, #EC732B);
    border-radius: 6px;
    font-size: 0.86rem;
}
.re-terms-doc code {
    background: var(--tm-code-bg);
    padding: 1px 5px;
    border-radius: 4px;
    font-size: 0.84em;
}
.re-terms-doc strong {
    color: var(--tm-heading);
}

.re-terms-modal-foot {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 24px;
    background: var(--tm-subtle);
    border-top: 1px solid var(--tm-border);
    flex-shrink: 0;
}
.re-terms-btn-sec,
.re-terms-btn-pri {
    min-height: 40px;
    padding: 0 18px;
    border-radius: 10px;
    font-family: inherit;
    font-size: 0.88rem;
    font-weight: 700;
    cursor: pointer;
    border: 1px solid transparent;
}
.re-terms-btn-sec {
    background: var(--tm-bg);
    border-color: var(--tm-border);
    color: var(--tm-heading);
}
.re-terms-btn-sec:hover {
    border-color: var(--tm-muted);
}
.re-terms-btn-pri {
    background: var(--re-orange, #EC732B);
    color: #FFFFFF;
}
.re-terms-btn-pri:hover {
    background: var(--re-orange-hover, #C65A1E);
}

@media (max-width: 767px) {
    .re-terms-backdrop {
        padding: 10px;
    }
    .re-terms-modal {
        max-height: 90vh;
        border-radius: 14px;
    }
    .re-terms-modal-head,
    .re-terms-modal-foot {
        padding: 14px 16px;
    }
    .re-terms-modal-body {
        padding: 16px;
        font-size: 0.86rem;
    }
    .re-terms-modal-foot {
        flex-direction: column-reverse;
        align-items: stretch;
    }
}
</style>

<div id="reTermsBackdrop" class="re-terms-backdrop" hidden>
    <div class="re-terms-modal" role="dialog" aria-modal="true" aria-labelledby="reTermsModalTitle">
        <div class="re-terms-modal-head">
            <h2 id="reTermsModalTitle">Términos y Condiciones — Rutas Express</h2>
            <button type="button" class="re-terms-close" id="reTermsCloseBtn" aria-label="Cerrar Términos y Condiciones">&times;</button>
        </div>
        <div class="re-terms-modal-body" tabindex="0">
            <?= re_render_terminos_html($terminosDocPath) ?>
        </div>
        <div class="re-terms-modal-foot">
            <button type="button" class="re-terms-btn-sec" id="reTermsCancelBtn">Cerrar</button>
            <button type="button" class="re-terms-btn-pri" id="reTermsAcceptBtn">Entendido y Acepto</button>
        </div>
    </div>
</div>

<script>
(function () {
    var backdrop = document.getElementById('reTermsBackdrop');
    var closeBtn = document.getElementById('reTermsCloseBtn');
    var cancelBtn = document.getElementById('reTermsCancelBtn');
    var acceptBtn = document.getElementById('reTermsAcceptBtn');
    var checkbox = document.getElementById('acepta_terminos');
    var lastTrigger = null;

    if (!backdrop) return;

    function openModal(trigger) {
        lastTrigger = trigger || document.activeElement;
        backdrop.hidden = false;
        document.body.style.overflow = 'hidden';
        if (closeBtn) closeBtn.focus();
    }

    function closeModal() {
        backdrop.hidden = true;
        document.body.style.overflow = '';
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
    }

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-open-terms]');
        if (trigger) {
            e.preventDefault();
            openModal(trigger);
        }
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (acceptBtn) {
        acceptBtn.addEventListener('click', function () {
            if (checkbox) {
                checkbox.checked = true;
                checkbox.dispatchEvent(new Event('change', { bubbles: true }));
            }
            closeModal();
        });
    }

    backdrop.addEventListener('click', function (e) {
        if (e.target === backdrop) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !backdrop.hidden) {
            closeModal();
        }
    });
})();
</script>
