<?php

declare(strict_types=1);

namespace EmailConfig\Catalog;

use EmailConfig\Domain\Tutorial;
use EmailConfig\Domain\TutorialGroup;

final class TutorialCatalog
{
    /** @var list<array{slug: string, name: string}> */
    private const GROUPS = [
        ['slug' => 'mobile', 'name' => 'Mobile'],
        ['slug' => 'desktop', 'name' => 'Desktop'],
        ['slug' => 'webmail', 'name' => 'Webmail'],
    ];

    /** @var list<array{slug: string, name: string, groupSlug: string}> */
    private const TUTORIALS = [
        ['slug' => 'blackberry',              'name' => 'BlackBerry',                              'groupSlug' => 'mobile'],
        ['slug' => 'gmail-android',           'name' => 'GMail (Android)',                         'groupSlug' => 'mobile'],
        ['slug' => 'incredimail',             'name' => 'IncrediMail',                             'groupSlug' => 'desktop'],
        ['slug' => 'iphone-imap',             'name' => 'iPhone (IMAP)',                           'groupSlug' => 'mobile'],
        ['slug' => 'iphone-pop3',             'name' => 'iPhone (POP3)',                           'groupSlug' => 'mobile'],
        ['slug' => 'mac-mail',                'name' => 'Mac Mail',                                'groupSlug' => 'desktop'],
        ['slug' => 'outlook-mac',             'name' => 'Outlook for Mac',                         'groupSlug' => 'desktop'],
        ['slug' => 'outlook-2003',            'name' => 'Outlook 2003',                            'groupSlug' => 'desktop'],
        ['slug' => 'outlook-2007',            'name' => 'Outlook 2007',                            'groupSlug' => 'desktop'],
        ['slug' => 'outlook-2010',            'name' => 'Outlook 2010',                            'groupSlug' => 'desktop'],
        ['slug' => 'outlook-2013',            'name' => 'Outlook 2013',                            'groupSlug' => 'desktop'],
        ['slug' => 'thunderbird-new-account', 'name' => 'Mozilla Thunderbird (Nova conta)',        'groupSlug' => 'desktop'],
        ['slug' => 'thunderbird-config',      'name' => 'Mozilla Thunderbird (Configurar)',        'groupSlug' => 'desktop'],
        ['slug' => 'outlook-express',         'name' => 'Outlook Express',                         'groupSlug' => 'desktop'],
        ['slug' => 'android-2-3',             'name' => 'Android 2.3',                             'groupSlug' => 'mobile'],
        ['slug' => 'android-4-0',             'name' => 'Android 4.0',                             'groupSlug' => 'mobile'],
        ['slug' => 'android-4-1',             'name' => 'Android 4.1',                             'groupSlug' => 'mobile'],
        ['slug' => 'gmail-web-forwarding',    'name' => 'Gmail Web (encaminhamento)',              'groupSlug' => 'webmail'],
        ['slug' => 'windows-8-mail',          'name' => 'Windows 8 Mail',                          'groupSlug' => 'desktop'],
        ['slug' => 'windows-live-mail',       'name' => 'Windows Live Mail',                       'groupSlug' => 'desktop'],
        ['slug' => 'windows-mail',            'name' => 'Windows Mail (Vista)',                    'groupSlug' => 'desktop'],
        ['slug' => 'windows-phone',           'name' => 'Windows Phone',                           'groupSlug' => 'mobile'],
    ];

    /** @return list<Tutorial> */
    public function all(): array
    {
        return array_map(
            static fn (array $row) => new Tutorial($row['slug'], $row['name'], $row['groupSlug']),
            self::TUTORIALS,
        );
    }

    public function findBySlug(string $slug): ?Tutorial
    {
        foreach (self::TUTORIALS as $row) {
            if ($row['slug'] === $slug) {
                return new Tutorial($row['slug'], $row['name'], $row['groupSlug']);
            }
        }
        return null;
    }

    /** @return list<TutorialGroup> */
    public function groups(): array
    {
        return array_map(
            static fn (array $row) => new TutorialGroup($row['slug'], $row['name']),
            self::GROUPS,
        );
    }

    /** @return list<Tutorial> */
    public function tutorialsInGroup(string $groupSlug): array
    {
        $result = [];
        foreach (self::TUTORIALS as $row) {
            if ($row['groupSlug'] === $groupSlug) {
                $result[] = new Tutorial($row['slug'], $row['name'], $row['groupSlug']);
            }
        }
        return $result;
    }
}
