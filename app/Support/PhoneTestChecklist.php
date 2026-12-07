<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

namespace App\Support;

/**
 * The checks in the phone test (/phone-test), written for people who are not technical. A check's `country` is ALL (every country)
 * or the ISO code of one country in COUNTRIES; its `languages` are the ISO 639-1 codes of the languages to test (en, sw, rw).
 * A result is saved under the key {country}.{index}.{language}, for example NG.4.sw, where the index is the position in this list.
 */
class PhoneTestChecklist
{
    /** The countries in the app, by ISO 3166-1 alpha-2 code ('ALL' in a check means every country) */
    public const array COUNTRIES = ['NG' => 'Nigeria', 'TZ' => 'Tanzania', 'GH' => 'Ghana', 'RW' => 'Rwanda', 'BI' => 'Burundi'];

    /** The languages each country is tested in, by ISO 639-1 code: en English, sw Kiswahili, rw Kinyarwanda */
    public const array COUNTRY_LANGUAGES = ['NG' => ['en'], 'TZ' => ['en', 'sw'], 'GH' => ['en'], 'RW' => ['en', 'rw'], 'BI' => ['en']];

    /** The languages of a check that apply to a country, in the order of the check (empty when none apply) */
    public static function languages(array $check, string $country): array
    {
        return array_values(array_intersect($check['languages'], self::COUNTRY_LANGUAGES[$country] ?? []));
    }

    public const array CHECKS = [
        ['section' => '1. Opening the app for the first time', 'todo' => 'Delete the AKILIMO app if it is on the phone, then install it again and open it.', 'see' => 'The first page asks you to choose a language (English, Kiswahili or Kinyarwanda). The language your phone uses is already chosen.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '1. Opening the app for the first time', 'todo' => 'Choose the language for this column, then press Next.', 'see' => 'All the next pages are in the language you chose. Nothing is left in English (except the long legal texts).', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '1. Opening the app for the first time', 'todo' => 'Look at the page about the disclaimer.', 'see' => 'You see a short text and an underlined link. Pressing the link opens the full text in a small window you can close.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '1. Opening the app for the first time', 'todo' => 'Look at the page about the terms and conditions.', 'see' => 'You see a short text and a link. Pressing the link opens the terms on a web page. The back button brings you back to the app.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '1. Opening the app for the first time', 'todo' => 'Look at the "About you" page.', 'see' => 'There are no questions about email or phone. One sentence tells you why the page asks its questions.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '1. Opening the app for the first time', 'todo' => 'Leave your last name, gender and interest empty and try to continue. Then answer them.', 'see' => 'These three must be filled in. Gender shows as a bar with choices. Interest shows as a list of cards. An empty answer shows a message that asks you to fill it in, and you cannot continue until you do.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '1. Opening the app for the first time', 'todo' => 'Choose where your farm is on the map.', 'see' => 'The map opens. A spot inside the shaded area is accepted. A spot outside the shaded area shows a message saying AKILIMO has no advice there yet.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '1. Opening the app for the first time', 'todo' => 'Look at the last page and press Save.', 'see' => 'Your answers are shown (no email or phone). After Save you reach the home page and the app does not close by itself.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '2. Using the app without an account', 'todo' => 'When the app asks you to sign in, look at the buttons.', 'see' => 'The main button says you can continue without an account. "Sign in" and "Create account" are smaller text buttons.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '2. Using the app without an account', 'todo' => 'Press the button to continue without an account.', 'see' => 'The window closes and every part of the app still works. The question does not come back for a week.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '2. Using the app without an account', 'todo' => 'Open your profile and press edit.', 'see' => 'Email, phone number and advice language can be filled in here. They are saved when you press Save.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '3. Steps and progress', 'todo' => 'Open an advice topic (for example maize or cassava) without answering anything.', 'see' => 'It shows "0 steps done".', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '3. Steps and progress', 'todo' => 'Open a step, then go back without saving.', 'see' => 'The step is NOT shown as completed.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '3. Steps and progress', 'todo' => 'Answer and save these steps: fertilizers, amount you can invest, yield, where you sell, and dates.', 'see' => 'Each saved step shows as completed and the number of steps done goes up correctly.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '3. Steps and progress', 'todo' => 'Go back to a saved step and remove your answer (for example remove all fertilizers), then return to the list.', 'see' => 'That step is no longer shown as completed.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '3. Steps and progress', 'todo' => 'Ask for advice while some steps are not finished.', 'see' => 'The app lists the steps that are not finished and lets you continue anyway or go back.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '4. Nigeria only', 'todo' => 'Open the cassava yield question.', 'see' => 'The list of yields appears and the app does not freeze or close.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'NG'],
        ['section' => '4. Nigeria only', 'todo' => 'First install an OLDER version of the app and make a Nigeria profile. Then update to the new version and open the yield question again.', 'see' => 'It still works after the update.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'NG'],
        ['section' => '4. Nigeria only', 'todo' => 'Open the list of starch factories.', 'see' => 'Only factories in Nigeria are listed. No factories from Tanzania.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'NG'],
        ['section' => '4. Nigeria only', 'todo' => 'Open the list of fertilizers.', 'see' => 'Urea and NPK 15:15:15 are in the list. (Ask the AKILIMO team to confirm the update was made on the server first.)', 'languages' => ['en', 'sw', 'rw'], 'country' => 'NG'],
        ['section' => '5. Tanzania only', 'todo' => 'Open the list of starch factories.', 'see' => 'Only factories in Tanzania are listed. No factories from Nigeria.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'TZ'],
        ['section' => '5. Tanzania only', 'todo' => 'Open the list of fertilizers.', 'see' => 'Urea is in the list and prices are in Tanzanian shillings.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'TZ'],
        ['section' => '5. Tanzania only', 'todo' => 'Go through an advice topic in Kiswahili.', 'see' => 'There is no English mixed in. Buttons, units and messages are all in Kiswahili.', 'languages' => ['sw'], 'country' => 'TZ'],
        ['section' => '6. Getting advice, also when things go wrong', 'todo' => 'Finish an advice topic and ask for advice with the internet on.', 'see' => 'Your advice appears. No error message.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '6. Getting advice, also when things go wrong', 'todo' => 'Turn on airplane mode and ask for advice.', 'see' => 'A clear message says there is no internet. Your answers are kept. When you turn the internet back on, trying again works.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '6. Getting advice, also when things go wrong', 'todo' => 'Ask the AKILIMO team to pause the advice service for a short time, then ask for advice.', 'see' => 'The app tells you in plain words that your advice is being prepared. You get a notification when it is ready.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '7. Having an account', 'todo' => 'Create an account, sign out, then sign in again.', 'see' => 'Both work. Messages are in the language you chose.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '7. Having an account', 'todo' => 'Ask for advice while signed in.', 'see' => 'It says the advice was saved to your account and you can find it under "Saved advice".', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '7. Having an account', 'todo' => 'Delete one saved advice, then press Undo.', 'see' => 'The advice is removed, and then it comes back when you press Undo.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '8. Ghana only', 'todo' => 'Choose Ghana as your country and place your farm on the map. Then open the list of fertilizers.', 'see' => 'A spot inside the shaded area is accepted. Prices are in Ghana cedis (GHS).', 'languages' => ['en'], 'country' => 'GH'],
        ['section' => '9. Rwanda only', 'todo' => 'Choose Rwanda as your country and place your farm on the map. Then open the list of fertilizers.', 'see' => 'A spot inside the shaded area is accepted. Prices are in Rwandan francs (RWF).', 'languages' => ['en', 'sw', 'rw'], 'country' => 'RW'],
        ['section' => '10. Burundi only', 'todo' => 'Choose Burundi as your country and place your farm on the map. Then open the list of fertilizers.', 'see' => 'A spot inside the shaded area is accepted. Prices are in Burundian francs (BIF).', 'languages' => ['en', 'sw', 'rw'], 'country' => 'BI'],
        ['section' => '8. Ghana only', 'todo' => 'Open the list of starch factories.', 'see' => 'Ayensu Starch Company is listed, and no factories from other countries. (The server may still have this factory switched off: ask the AKILIMO team.)', 'languages' => ['en'], 'country' => 'GH'],
        ['section' => '9. Rwanda only', 'todo' => 'Open the list of starch factories.', 'see' => 'Kinazi Cassava Plant is listed, and no factories from other countries. (The server may still have this factory switched off: ask the AKILIMO team.)', 'languages' => ['en', 'sw', 'rw'], 'country' => 'RW'],
        ['section' => '11. Advice: fertilizer', 'todo' => 'Open fertilizer advice. Look at the list of steps, answer every step it lists (fertilizers you can buy, amount you can invest, yield, where you sell, dates), then ask for advice.', 'see' => 'Each step opens and saves. When you ask for advice you get a fertilizer plan with amounts and costs, with no error message and no English in Kiswahili or Kinyarwanda.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '12. Advice: planting practices', 'todo' => 'Open planting practices advice. Look at the list of steps, answer every step it lists, then ask for advice.', 'see' => 'Each step opens and saves. When you ask for advice you get advice on planting practices, with no error message and no English in Kiswahili or Kinyarwanda.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '13. Advice: scheduled planting', 'todo' => 'Open scheduled planting advice. Look at the list of steps, answer every step it lists (dates, where you sell, current yield), then ask for advice.', 'see' => 'Each step opens and saves. When you ask for advice you get advice on the best time to plant and harvest, with no error message and no English in Kiswahili or Kinyarwanda.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '14. Advice: best planting date', 'todo' => 'Open planting and harvest date advice. Look at the list of steps, enter your planting and harvest dates, then ask for advice.', 'see' => 'Each step opens and saves. When you ask for advice you get advice for your location and dates, with no error message and no English in Kiswahili or Kinyarwanda.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '15. Advice: cassava with maize', 'todo' => 'Open cassava and maize together advice. Look at the list of steps, answer every step it lists (fertilizers, dates, where you sell cassava and maize, maize result), then ask for advice.', 'see' => 'Each step opens and saves. When you ask for advice you get advice for growing cassava and maize together, with no error message and no English in Kiswahili or Kinyarwanda.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '16. Advice: cassava with sweet potato', 'todo' => 'Open cassava and sweet potato together advice. Look at the list of steps, answer every step it lists (fertilizers, dates, where you sell cassava and sweet potato), then ask for advice.', 'see' => 'Each step opens and saves. When you ask for advice you get advice for growing cassava and sweet potato together, with no error message and no English in Kiswahili or Kinyarwanda.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '3. Steps and progress', 'todo' => 'Save the tractor access step and the weed control step, then go back to the list.', 'see' => 'Both show as completed. These two steps keep showing as completed even if you change the answer later. This is known, so do not report it as a failure.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '17. Home, settings and messages', 'todo' => 'Open the home page and press each card: advice, profile and settings.', 'see' => 'Each card opens its page, and the back button brings you back to the home page. The app does not close by itself.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '17. Home, settings and messages', 'todo' => 'Go to Settings and choose the Dark theme, then Light, then System. Each time look at the home page, one advice topic and Settings.', 'see' => 'The app starts in the Light theme. Each choice changes the colours at once, stays after you close and open the app, and all words can be read.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
        ['section' => '17. Home, settings and messages', 'todo' => 'Open Messages.', 'see' => 'The messages are listed. Pressing one opens it and you can read all of it. If there are none, a short message says so.', 'languages' => ['en', 'sw', 'rw'], 'country' => 'ALL'],
    ];

    /** Every valid result key for a country, like NG.4.sw (country, position in the list, language), used to refuse anything else a client sends */
    public static function keys(string $country): array
    {
        $keys = [];
        foreach (self::CHECKS as $index => $check) {
            if ($check['country'] !== 'ALL' && $check['country'] !== $country) {
                continue;
            }
            foreach (self::languages($check, $country) as $language) {
                $keys[] = "{$country}.{$index}.{$language}";
            }
        }

        return $keys;
    }

    /** The check keys without a language: where notes and screenshots are kept (for example NG.4) */
    public static function checkKeys(): array
    {
        $keys = [];
        foreach (self::CHECKS as $index => $check) {
            foreach (array_keys(self::COUNTRIES) as $country) {
                if (($check['country'] === 'ALL' || $check['country'] === $country) && self::languages($check, $country) !== []) {
                    $keys[] = "{$country}.{$index}";
                }
            }
        }

        return $keys;
    }
}
