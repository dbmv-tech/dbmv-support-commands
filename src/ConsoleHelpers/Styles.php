<?php

namespace Meanify\SupportCommands\ConsoleHelpers;

use Symfony\Component\Console\Formatter\OutputFormatterStyle;

class Styles
{
    public static $OUTPUT_COLOR_BLACK = 'black';

    public static $OUTPUT_COLOR_RED = 'red';

    public static $OUTPUT_COLOR_GREEN = 'green';

    public static $OUTPUT_COLOR_YELLOW = 'yellow';

    public static $OUTPUT_COLOR_BLUE = 'blue';

    public static $OUTPUT_COLOR_MAGENTA = 'magenta';

    public static $OUTPUT_COLOR_CYAN = 'cyan';

    public static $OUTPUT_COLOR_WHITE = 'white';

    public static $OUTPUT_COLOR_GRAY = 'gray';

    public static $OUTPUT_COLOR_DEFAULT = 'default';

    public static $OUTPUT_BRIGHT_COLOR_RED = 'bright-red';

    public static $OUTPUT_BRIGHT_COLOR_GREEN = 'bright-green';

    public static $OUTPUT_BRIGHT_COLOR_YELLOW = 'bright-yellow';

    public static $OUTPUT_BRIGHT_COLOR_BLUE = 'bright-blue';

    public static $OUTPUT_BRIGHT_COLOR_MAGENTA = 'bright-magenta';

    public static $OUTPUT_BRIGHT_COLOR_CYAN = 'bright-cyan';

    public static $OUTPUT_BRIGHT_COLOR_WHITE = 'bright-white';

    public static $OUTPUT_OPTION_BOLD = 'bold';

    public static $OUTPUT_OPTION_UNDERSCORE = 'underscore';

    public static $OUTPUT_OPTION_BLINK = 'blink';

    public static $OUTPUT_OPTION_REVERSE = 'reverse';

    public static $OUTPUT_OPTION_CONCEAL = 'conceal';

    /**
     * @return OutputFormatterStyle
     */
    public static function custom(string $foreground = '', string $background = '', array $options = [])
    {
        return new OutputFormatterStyle($foreground, $background, $options);
    }

    /**
     * @return OutputFormatterStyle
     */
    public static function foregroundGray(array $options = [])
    {
        return new OutputFormatterStyle('#ababab', '', $options);
    }

    /**
     * @return OutputFormatterStyle
     */
    public static function foregroundYellow(array $options = [])
    {
        return new OutputFormatterStyle('#A2734C', '', $options);
    }
}
