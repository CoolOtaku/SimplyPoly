jQuery(document).ready(function ($) {
    function formatLang(lang) {
        if (!lang.id) return lang.text;
        const flagUrl = $(lang.element).data('flag');
        if (!flagUrl) return lang.text;
        return $('<span><img src="' + flagUrl + '" width="20" style="margin-right:8px;vertical-align:middle;"> ' + lang.text + '</span>');
    }

    if ($.fn.select2) {
        $('#language-select').select2({
            templateResult: formatLang,
            templateSelection: formatLang,
            width: 'resolve'
        });

        $('#default-language').select2({
            templateResult: formatLang,
            templateSelection: formatLang
        });
    }
});

window.copySortcode = async function (button) {
    const input = button.previousElementSibling;
    if (!input) return;

    input.select();
    input.setSelectionRange(0, 99999);

    let copied = false;
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(input.value);
            copied = true;
        } else {
            copied = document.execCommand('copy');
        }
    } catch (error) {
        copied = document.execCommand('copy');
    }

    if (!copied) return;

    const lang = document.documentElement.lang || 'en';

    const messages = {
        'uk': 'Скопійовано!',
        'en': 'Copied!'
    };
    const copiedText = messages[lang] || messages['en'];

    const originalText = button.innerText;
    button.innerText = copiedText;
    button.setAttribute('aria-label', copiedText);
    button.classList.add('is-copied');

    window.setTimeout(() => {
        button.innerText = originalText;
        button.removeAttribute('aria-label');
        button.classList.remove('is-copied');
    }, 1500);
}
