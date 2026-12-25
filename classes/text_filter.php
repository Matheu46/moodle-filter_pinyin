<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Main text filter class for filter_pinyin.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace filter_pinyin;

/**
 * Chinese Pinyin text filter.
 *
 * Converts inline markup ({汉字|pinyin}) and custom word list entries
 * into semantic HTML5 ruby annotations with optional tone coloring.
 *
 * @package    filter_pinyin
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text_filter extends \core_filters\text_filter {
    /**
     * Regex matching HTML blocks that must never be modified and standalone HTML tags.
     *
     * Skips <script>, <style>, <code>, <pre>, <textarea>, and existing <ruby> blocks,
     * as well as any individual HTML tag so attributes are never altered.
     */
    private const HTML_TOKEN_PATTERN =
        '/(<(?:script|style|code|pre|textarea|ruby)\b[^>]*>.*?<\/(?:script|style|code|pre|textarea|ruby)>|<[^>]+>)/is';

    /** @var string Inline markup pattern: {hanzi|pinyin}. */
    private const INLINE_PATTERN = '/\{([^{}|]+)\|([^{}|]+)\}/u';

    /** @var array<string, string>|null Cached merged word list for this filter instance. */
    private ?array $wordlist = null;

    /** @var string|null Compiled regex for the custom word list. */
    private ?string $wordlistregex = null;

    /** @var string|null Cached tone coloring mode for this filter instance. */
    private ?string $tonecoloring = null;

    /** @var string|null Cached display mode for this filter instance. */
    private ?string $displaymode = null;

    /** @var string|null Cached dictionary mode for this filter instance. */
    private ?string $dictionarymode = null;

    /** @var bool|null Cached inline markup enabled flag. */
    private ?bool $enableinline = null;

    /** @var array<int, array<string, string>>|null Cached ordered config chain (ancestors + local). */
    private ?array $configchain = null;

    /** @var string[] Valid reader toggle toolbar positions. */
    public const TOGGLE_POSITIONS = [
        'bottom-left',
        'bottom-right',
        'bottom-center',
        'top-left',
        'top-right',
    ];

    /**
     * Setup page requirements (AMD toggle and touch-hover helper).
     *
     * Resolves toggle settings against $page->context (rather than $this->context), because Moodle
     * frequently invokes setup() first for context_system when rendering navbar or header strings
     * before reaching the course or activity content.
     *
     * @param \moodle_page $page The page being prepared.
     * @param \core\context $context The current filter context.
     */
    public function setup($page, $context) {
        if ($page->requires->should_create_one_time_item_now('filter_pinyin_setup')) {
            $targetcontext = $page->context ?? $context;
            $chain = $this->get_config_chain_for_context($targetcontext);
            $page->requires->js_call_amd('filter_pinyin/toggle', 'init', [
                $this->resolve_toggle_enabled($chain),
                $this->resolve_toggle_position($chain),
            ]);
        }
    }

    /**
     * Filter the given text, adding Pinyin ruby annotations.
     *
     * @param string $text HTML text to filter.
     * @param array $options Filter options.
     * @return string Filtered HTML text.
     */
    public function filter($text, array $options = []) {
        if (!is_string($text) || $text === '' || is_numeric($text)) {
            return $text;
        }

        $enableinline = $this->is_inline_enabled();
        $wordlist = $this->get_wordlist();
        $minhsk = dictionary::get_min_hsk_level($this->get_dictionary_mode());
        $hasinlinecandidate = $enableinline && str_contains($text, '{') && str_contains($text, '|');
        $hasdictcandidate = ($minhsk !== null) && (preg_match('/\p{Han}/u', $text) === 1);

        if (!$hasinlinecandidate && empty($wordlist) && !$hasdictcandidate) {
            return $text;
        }

        $tonecoloring = $this->get_tone_coloring();
        $displaymode = $this->get_display_mode();
        $seen = [];

        // Pass 1: Process explicit inline markup {汉字|pinyin}.
        if ($hasinlinecandidate) {
            $text = $this->transform_text_nodes($text, static function (string $node) use (
                $tonecoloring,
                $displaymode,
                &$seen
            ): string {
                if (!str_contains($node, '{')) {
                    return $node;
                }
                return preg_replace_callback(
                    self::INLINE_PATTERN,
                    static function (array $matches) use ($tonecoloring, $displaymode, &$seen): string {
                        $hanzi = trim($matches[1]);
                        $reading = trim($matches[2]);
                        if ($hanzi === '' || $reading === '') {
                            return $matches[0];
                        }
                        if ($displaymode === pinyin_converter::DISPLAY_FIRST) {
                            if (isset($seen[$hanzi])) {
                                return s($hanzi);
                            }
                            $seen[$hanzi] = true;
                        }
                        return pinyin_converter::render_ruby($hanzi, $reading, $tonecoloring, $displaymode);
                    },
                    $node
                ) ?? $node;
            });
        }

        // Pass 2: Apply custom word list (skips <ruby> tags generated in Pass 1 or already present).
        if (!empty($wordlist)) {
            $regex = $this->get_wordlist_regex();
            if ($regex !== null) {
                $text = $this->transform_text_nodes($text, static function (string $node) use (
                    $regex,
                    $wordlist,
                    $tonecoloring,
                    $displaymode,
                    &$seen
                ): string {
                    return preg_replace_callback(
                        $regex,
                        static function (array $matches) use ($wordlist, $tonecoloring, $displaymode, &$seen): string {
                            $hanzi = $matches[0];
                            if ($displaymode === pinyin_converter::DISPLAY_FIRST) {
                                if (isset($seen[$hanzi])) {
                                    return s($hanzi);
                                }
                                $seen[$hanzi] = true;
                            }
                            return pinyin_converter::render_ruby($hanzi, $wordlist[$hanzi], $tonecoloring, $displaymode);
                        },
                        $node
                    ) ?? $node;
                });
            }
        }

        // Pass 3: Automatic local HSK dictionary (skips <ruby> tags generated in Pass 1 and Pass 2).
        if ($hasdictcandidate) {
            $text = $this->transform_text_nodes($text, static function (string $node) use (
                $minhsk,
                $tonecoloring,
                $displaymode,
                &$seen
            ): string {
                return dictionary::annotate_text($node, $minhsk, $tonecoloring, $displaymode, $seen);
            });
        }

        return $text;
    }

    /**
     * Apply a callback only to plain text nodes, preserving HTML tags and protected blocks.
     *
     * @param string $html Input HTML string.
     * @param callable $callback Function receiving a plain text node and returning transformed HTML.
     * @return string Transformed HTML string.
     */
    private function transform_text_nodes(string $html, callable $callback): string {
        $tokens = preg_split(self::HTML_TOKEN_PATTERN, $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($tokens === false) {
            return $html;
        }

        $result = '';
        foreach ($tokens as $index => $token) {
            if ($token === '') {
                continue;
            }
            // Odd indices are captured HTML tags or protected blocks; even indices are text nodes.
            if (($index % 2) === 1) {
                $result .= $token;
            } else {
                $result .= $callback($token);
            }
        }

        return $result;
    }

    /**
     * Check whether inline markup processing is enabled.
     *
     * @return bool
     */
    private function is_inline_enabled(): bool {
        if ($this->enableinline === null) {
            $value = get_config('filter_pinyin', 'enableinline');
            $this->enableinline = ($value === false) ? true : (bool) $value;
        }
        return $this->enableinline;
    }

    /**
     * Get the effective tone coloring mode (cascades site -> category -> course -> activity).
     *
     * @return string
     */
    private function get_tone_coloring(): string {
        if ($this->tonecoloring === null) {
            $valid = [
                pinyin_converter::COLOR_BOTH,
                pinyin_converter::COLOR_PINYIN,
                pinyin_converter::COLOR_NONE,
            ];

            $global = get_config('filter_pinyin', 'tonecoloring');
            $effective = (is_string($global) && in_array($global, $valid, true))
                ? $global
                : pinyin_converter::COLOR_BOTH;

            foreach ($this->get_config_chain() as $config) {
                $value = $config['tonecoloring'] ?? '';
                if (is_string($value) && in_array($value, $valid, true)) {
                    $effective = $value;
                }
            }

            $this->tonecoloring = $effective;
        }

        return $this->tonecoloring;
    }

    /**
     * Get the effective display mode (cascades site -> category -> course -> activity).
     *
     * @return string
     */
    private function get_display_mode(): string {
        if ($this->displaymode === null) {
            $valid = [
                pinyin_converter::DISPLAY_ALWAYS,
                pinyin_converter::DISPLAY_HOVER,
                pinyin_converter::DISPLAY_FIRST,
            ];

            $global = get_config('filter_pinyin', 'displaymode');
            $effective = (is_string($global) && in_array($global, $valid, true))
                ? $global
                : pinyin_converter::DISPLAY_ALWAYS;

            foreach ($this->get_config_chain() as $config) {
                $value = $config['displaymode'] ?? '';
                if (is_string($value) && in_array($value, $valid, true)) {
                    $effective = $value;
                }
            }

            $this->displaymode = $effective;
        }

        return $this->displaymode;
    }

    /**
     * Get the effective automatic dictionary mode (cascades site -> category -> course -> activity).
     *
     * @return string
     */
    private function get_dictionary_mode(): string {
        if ($this->dictionarymode === null) {
            $valid = dictionary::get_valid_modes();

            $global = get_config('filter_pinyin', 'dictionarymode');
            $effective = (is_string($global) && in_array($global, $valid, true))
                ? $global
                : dictionary::MODE_ALL;

            foreach ($this->get_config_chain() as $config) {
                $value = $config['dictionarymode'] ?? '';
                if (is_string($value) && in_array($value, $valid, true)) {
                    $effective = $value;
                }
            }

            $this->dictionarymode = $effective;
        }

        return $this->dictionarymode;
    }

    /**
     * Resolve whether the floating student toggle toolbar is enabled for a given config chain.
     *
     * @param array $chain Ordered config chain (highest ancestor to target context).
     * @return bool
     */
    private function resolve_toggle_enabled(array $chain): bool {
        $global = get_config('filter_pinyin', 'showtoggle');
        $effective = ($global === false) ? true : (bool) $global;

        foreach ($chain as $config) {
            $value = $config['showtoggle'] ?? '';
            if ($value === '1' || $value === '0') {
                $effective = ($value === '1');
            }
        }

        return $effective;
    }

    /**
     * Resolve the effective reader toggle toolbar position for a given config chain.
     *
     * @param array $chain Ordered config chain (highest ancestor to target context).
     * @return string
     */
    private function resolve_toggle_position(array $chain): string {
        $global = get_config('filter_pinyin', 'toggleposition');
        $effective = (is_string($global) && in_array($global, self::TOGGLE_POSITIONS, true))
            ? $global
            : 'bottom-left';

        foreach ($chain as $config) {
            $value = $config['toggleposition'] ?? '';
            if (is_string($value) && in_array($value, self::TOGGLE_POSITIONS, true)) {
                $effective = $value;
            }
        }

        return $effective;
    }

    /**
     * Get the merged and sorted custom word list (cascades site -> category -> course -> activity).
     *
     * @return array<string, string>
     */
    private function get_wordlist(): array {
        if ($this->wordlist === null) {
            $siteraw = (string) (get_config('filter_pinyin', 'customwordlist') ?: '');
            $merged = wordlist_parser::parse($siteraw);

            foreach ($this->get_config_chain() as $config) {
                $raw = (string) ($config['customwordlist'] ?? '');
                if ($raw !== '') {
                    $merged = array_merge($merged, wordlist_parser::parse($raw));
                }
            }

            $this->wordlist = wordlist_parser::merge_and_sort($merged, []);
        }

        return $this->wordlist;
    }

    /**
     * Load local filter_config values from ancestor contexts (top-down) plus this context's localconfig.
     *
     * Moodle core's filter_get_active_in_context() only loads {filter_config} for the exact context,
     * so course-level filter settings are not automatically passed into activity (module) contexts.
     * This method resolves parent contexts with request-level caching.
     *
     * @return array Ordered list of config maps from highest ancestor to current context.
     */
    private function get_config_chain(): array {
        if ($this->configchain !== null) {
            return $this->configchain;
        }

        $chain = $this->load_ordered_configs($this->context->get_parent_context_ids());
        if (!empty($this->localconfig)) {
            $chain[] = $this->localconfig;
        }

        $this->configchain = $chain;
        return $this->configchain;
    }

    /**
     * Build the ordered config chain (ancestors + target context) for any given context.
     *
     * @param \core\context $targetcontext The context to resolve settings for.
     * @return array Ordered list of config maps from highest ancestor to $targetcontext.
     */
    private function get_config_chain_for_context(\core\context $targetcontext): array {
        if ($targetcontext->id === $this->context->id) {
            return $this->get_config_chain();
        }

        $contextids = array_merge([$targetcontext->id], $targetcontext->get_parent_context_ids());
        return $this->load_ordered_configs($contextids);
    }

    /**
     * Load and order {filter_config} entries top-down for a bottom-up list of context IDs.
     *
     * @param array $contextids Context IDs ordered from most specific to system.
     * @return array Ordered list of non-empty config maps from highest ancestor down.
     */
    private function load_ordered_configs(array $contextids): array {
        $ids = array_values(array_filter(
            $contextids,
            static fn(int $id): bool => $id !== SYSCONTEXTID
        ));

        if (empty($ids)) {
            return [];
        }

        // Order top-down (category -> course -> module) so deeper contexts override higher ones.
        $ids = array_reverse($ids);
        $configs = $this->load_parent_configs($ids);
        $chain = [];

        foreach ($ids as $ctxid) {
            if (!empty($configs[$ctxid])) {
                $chain[] = $configs[$ctxid];
            }
        }

        return $chain;
    }

    /**
     * Fetch {filter_config} records for parent contexts using a request-level cache.
     *
     * @param int[] $parentids Ancestor context IDs (excluding system context).
     * @return array<int, array<string, string>> Map of contextid => [name => value].
     */
    private function load_parent_configs(array $parentids): array {
        global $DB;

        $cache = \cache::make_from_params(\cache_store::MODE_REQUEST, 'filter_pinyin', 'parentconfig');
        $result = [];
        $missing = [];

        foreach ($parentids as $ctxid) {
            $cached = $cache->get($ctxid);
            if ($cached !== false) {
                $result[$ctxid] = $cached;
            } else {
                $missing[] = $ctxid;
            }
        }

        if (!empty($missing)) {
            [$insql, $inparams] = $DB->get_in_or_equal($missing, SQL_PARAMS_NAMED);
            $params = array_merge(['filter' => 'pinyin'], $inparams);
            $records = $DB->get_records_select(
                'filter_config',
                "filter = :filter AND contextid $insql",
                $params,
                '',
                'id, contextid, name, value'
            );

            $loaded = array_fill_keys($missing, []);
            foreach ($records as $record) {
                $loaded[(int) $record->contextid][$record->name] = $record->value;
            }

            foreach ($loaded as $ctxid => $cfg) {
                $cache->set($ctxid, $cfg);
                $result[$ctxid] = $cfg;
            }
        }

        return $result;
    }

    /**
     * Compile a single longest-first regex matching all custom word list entries.
     *
     * @return string|null Compiled PCRE pattern or null if the word list is empty.
     */
    private function get_wordlist_regex(): ?string {
        if ($this->wordlistregex !== null) {
            return $this->wordlistregex;
        }

        $wordlist = $this->get_wordlist();
        if (empty($wordlist)) {
            return null;
        }

        $escaped = array_map(static function (string $key): string {
            return preg_quote($key, '/');
        }, array_keys($wordlist));

        $this->wordlistregex = '/(' . implode('|', $escaped) . ')/u';
        return $this->wordlistregex;
    }
}
