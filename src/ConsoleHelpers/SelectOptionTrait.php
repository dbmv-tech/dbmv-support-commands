<?php

namespace Meanify\SupportCommands\ConsoleHelpers;

trait SelectOptionTrait
{
    /**
     * Select an option from a list, with navigation support (up/down arrows).
     *
     * @param  array  $options  - The list of options to choose from
     * @param  string  $prompt  - The prompt message to display
     * @return string - The selected option
     */
    public function selectOption(array $options, string $prompt = 'Please select an option:')
    {
        if (empty($options))
        {
            $this->error('No options available.');

            return;
        }

        // Use choice() to allow the user to select an option
        return $this->choice($prompt, $options);
    }
}
