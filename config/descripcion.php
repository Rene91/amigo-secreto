<?php
// Formato permitido para las descripciones de juegos. Nunca se imprimen atributos HTML.
const DESCRIPTION_PREFIX = '<!--descripcion-formato-->';

function descripcion_limpiar_html(string $input): string {
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="description-root">' . $input . '</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $root = $dom->getElementById('description-root');
    $allowed = ['p', 'br', 'strong', 'em', 'u', 'ul', 'ol', 'li', 'h3', 'blockquote'];
    $blocked = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'video', 'audio'];
    $render = static function (DOMNode $node) use (&$render, $allowed, $blocked): string {
        if ($node instanceof DOMText) return h($node->nodeValue);
        if (!$node instanceof DOMElement) return '';
        $tag = strtolower($node->tagName);
        if (in_array($tag, $blocked, true)) return '';
        $body = '';
        foreach ($node->childNodes as $child) $body .= $render($child);
        if ($tag === 'b') $tag = 'strong';
        if ($tag === 'i') $tag = 'em';
        if ($tag === 'div') $tag = 'p';
        if (!in_array($tag, $allowed, true)) return $body;
        return $tag === 'br' ? '<br>' : '<' . $tag . '>' . $body . '</' . $tag . '>';
    };
    $html = '';
    if ($root) foreach ($root->childNodes as $child) $html .= $render($child);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    return trim($html);
}

function descripcion_guardar(string $input): string {
    $html = descripcion_limpiar_html(mb_substr($input, 0, 10000));
    return trim(strip_tags($html)) === '' ? '' : DESCRIPTION_PREFIX . $html;
}

function descripcion_html(string $stored): string {
    if (substr($stored, 0, strlen(DESCRIPTION_PREFIX)) === DESCRIPTION_PREFIX) {
        return descripcion_limpiar_html(substr($stored, strlen(DESCRIPTION_PREFIX)));
    }
    return nl2br(h($stored)); // Descripciones anteriores: texto plano.
}

function descripcion_texto(string $stored): string {
    if (substr($stored, 0, strlen(DESCRIPTION_PREFIX)) !== DESCRIPTION_PREFIX) return $stored;
    $html = descripcion_html($stored);
    $html = preg_replace('#</(?:p|li|h3|blockquote)>|<br>#i', ' ', $html);
    return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}
