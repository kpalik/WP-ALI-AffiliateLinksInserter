<?php
defined( 'ABSPATH' ) || exit;

/**
 * Content replacer – scans post content and replaces keywords with affiliate links.
 * Runs on the_content filter. Skips HTML tags and existing <a> anchors.
 */
class ALI_Replacer {

    /** Cache of active links for the current request. */
    private static array $links = [];

    public static function init(): void {
        add_filter( 'the_content', [ __CLASS__, 'process' ], 20 );
    }

    /**
     * Main entry point called by the_content filter.
     */
    public static function process( string $content ): string {
        if ( is_admin() || empty( $content ) ) {
            return $content;
        }

        // Only run on singular posts/pages unless option says otherwise.
        $settings = get_option( 'ali_settings', [] );
        if ( empty( $settings['run_on_archives'] ) && ! is_singular() ) {
            return $content;
        }

        self::load_links();
        if ( empty( self::$links ) ) {
            return $content;
        }

        $post_id = get_the_ID() ?: 0;

        foreach ( self::$links as $link ) {
            $content = self::replace_keywords( $content, $link, $post_id );
        }

        return $content;
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private static function load_links(): void {
        if ( ! empty( self::$links ) ) {
            return;
        }
        $cached = wp_cache_get( 'ali_active_links', 'ali' );
        if ( false !== $cached ) {
            self::$links = $cached;
            return;
        }
        self::$links = ALI_DB::get_all_links( true );
        wp_cache_set( 'ali_active_links', self::$links, 'ali', 300 );
    }

    /**
     * Replace occurrences of each keyword in $link['keywords'] inside $content.
     * Respects max_per_post and does not replace inside HTML tags or existing links.
     *
     * Case sensitivity is controlled by the global 'ali_settings' option.
     * Default: case-insensitive (flag `i`). The original casing from the content
     * is always preserved in the anchor text unless a custom label is set.
     */
    private static function replace_keywords( string $content, array $link, int $post_id ): string {
        $keywords = self::parse_keywords( $link['keywords'] );
        $max      = (int) $link['max_per_post'];
        $replaced = 0;

        $settings       = get_option( 'ali_settings', [] );
        $case_sensitive = ! empty( $settings['case_sensitive'] );

        // `u` flag always on for proper UTF-8 multibyte support.
        // `i` flag added unless user explicitly chose case-sensitive matching.
        $flags = $case_sensitive ? 'u' : 'iu';

        foreach ( $keywords as $kw ) {
            if ( empty( $kw ) ) {
                continue;
            }

            $escaped_kw = preg_quote( $kw, '/' );

            // Match keyword that is NOT already inside an HTML tag or <a>…</a>.
            // Capture group 1 holds the exact text as it appears in the content
            // (original casing preserved) – used as anchor text when no label set.
            //
            // When require_at = 1: the full match is @Keyword (@ consumed, not captured),
            // so the anchor text is just the keyword without the @ sign.
            // When require_at = 0: standard word-boundary match.
            if ( ! empty( $link['require_at'] ) ) {
                // Must be preceded by @ which itself must not be part of a word/email.
                // (?<!\S) ensures @ appears after whitespace or start of string / tag.
                $pattern = '/(?:^|(?<=[\s>]))@(' . $escaped_kw . ')(?!\w)(?![^<]*>)(?![^<]*<\/a>)/' . $flags;
            } else {
                // Must NOT be preceded by @ (which is reserved for require_at = 1 links) or a word character.
                // Lookahead (?![^<]*>) ensures the keyword is not inside an HTML tag attribute.
                $pattern = '/(?<!@)(?<!\w)(' . $escaped_kw . ')(?!\w)(?![^<]*>)(?![^<]*<\/a>)/' . $flags;
            }

            $content = preg_replace_callback(
                $pattern,
                function ( $matches ) use ( $link, $max, &$replaced ) {
                    if ( $max > 0 && $replaced >= $max ) {
                        return $matches[0];
                    }
                    $replaced++;
                    // Pass the matched text (original casing) so the anchor text
                    // mirrors what was written in the post, e.g. "DoWoLNYmi LiTeraMi".
                    return self::build_link( $link, $matches[1] );
                },
                $content
            );
        }

        return $content;
    }

    /**
     * Build the <a> tag HTML for a given link record and matched keyword text.
     */
    public static function build_link( array $link, string $matched_text = '' ): string {
        $href    = esc_url( $link['url'] );
        $text    = ! empty( $link['label'] ) ? esc_html( $link['label'] ) : esc_html( $matched_text );
        $rel     = $link['nofollow'] ? ' rel="nofollow sponsored"' : '';
        $target  = $link['new_tab']  ? ' target="_blank"' : '';
        $data_id = (int) $link['id'];

        // Build title attribute: tooltip + optional benefit suffix.
        $tooltip = trim( $link['tooltip'] ?? '' );
        $benefit = trim( $link['benefit'] ?? '' );

        $title_parts = [];
        if ( $tooltip !== '' ) {
            $title_parts[] = $tooltip;
        }
        if ( $benefit !== '' ) {
            $title_parts[] = 'TWOJA KORZYŚĆ: ' . $benefit;
        }

        $title = $title_parts
            ? ' title="' . esc_attr( implode( ' | ', $title_parts ) ) . '"'
            : '';

        return sprintf(
            '<a href="%s"%s%s%s data-ali-id="%d">%s</a>',
            $href,
            $rel,
            $target,
            $title,
            $data_id,
            $text
        );
    }

    /**
     * Split keyword string by comma or newline, trim each entry.
     * @return string[]
     */
    private static function parse_keywords( string $raw ): array {
        $parts = preg_split( '/[,\n]+/', $raw );
        return array_filter( array_map( 'trim', $parts ) );
    }
}
