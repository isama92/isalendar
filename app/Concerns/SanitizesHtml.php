<?php

declare(strict_types=1);

namespace App\Concerns;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

trait SanitizesHtml
{
    /**
     * Keeps basic text formatting and links. Other tags are removed but their text stays,
     * except for scripts and styles, which are removed completely.
     */
    public function sanitizeHtml(mixed $html): mixed
    {
        if (! is_string($html)) {
            return $html;
        }

        return (new HtmlSanitizer($this->htmlSanitizerConfig()))->sanitize($html);
    }

    private function htmlSanitizerConfig(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block)
            ->dropElement('script')
            ->dropElement('style')
            ->allowElement('a', ['href', 'target'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowElement('ol', ['start'])
            // The default limit silently cuts off long descriptions.
            ->withMaxInputLength(-1);

        foreach (['p', 'br', 'strong', 'em', 'ul', 'li', 'b', 'i', 'u'] as $element) {
            $config = $config->allowElement($element);
        }

        return $config;
    }
}
