<?php
declare(strict_types=1);

return [
    'siteName' => 'Aoi.Kagase Works',
    'analyticsMeasurementId' => getenv('GA_MEASUREMENT_ID') ?: 'G-S5PLWYXGSR',
    'navigation' => [
        ['label' => 'トップ', 'href' => '/'],
        ['label' => 'Works', 'href' => '/works.php'],
        ['label' => 'Blog', 'href' => '/blog/'],
        ['label' => 'About', 'href' => '/about.php'],
        ['label' => 'Links', 'href' => '/links.php'],
    ],
    'socials' => [
        ['label' => 'X', 'href' => 'https://x.com/AoiKagase', 'icon' => '/img/icon-x.svg'],
        ['label' => 'Fediverse (Iceshrimp.NET)', 'href' => 'https://alone.aokaga.work/AoiKagase', 'icon' => '/img/icon-iceshrimp.png'],
        ['label' => 'Pawoo / Mastodon', 'href' => 'https://pawoo.net/@aoikagase', 'icon' => '/img/icon-mastodon.svg'],
        ['label' => 'Misskey', 'href' => 'https://nemudaru.uk/@aoikagase', 'icon' => '/img/icon-misskey.png'],
    ],
    'featuredProjects' => [
        ['name' => 'Amxx-Laser-TripMine-Entity', 'kind' => 'GoldSrc / AMX Mod X', 'description' => 'Counter-Strike 1.6などのサーバーMOD向けレーザートリップマイン。', 'url' => null],
        ['name' => 'Amxx-Module-Redis', 'kind' => 'C++ / Redis', 'description' => 'AMX Mod XプラグインからRedisを扱うためのモジュール。', 'url' => null],
        ['name' => 'MediaPlayer X-Ark', 'kind' => 'C# / Windows', 'description' => '学生時代から続く、シンプルなメディアプレイヤーの次世代版。', 'url' => null],
    ],
    'projectProfileUrl' => 'https://github.com/AoiKagase',
    'siteBanner' => [
        'src' => '/img/banner.svg',
        'href' => '/',
        'alt' => 'Aoi.Kagase Works',
    ],
    'works' => [
        [
            'title' => 'Game / Unity',
            'source' => 'unityroom',
            'orderNote' => '公開日順',
            'items' => [
                ['name' => 'Intercept Rush', 'href' => 'https://unityroom.com/games/intercept_rush', 'date' => '2026-06-02'],
                ['name' => 'Broken Blocks', 'href' => 'https://unityroom.com/games/broken_blocks', 'date' => '2018-12-23'],
                ['name' => 'Invisible TreasureHunt', 'href' => 'https://unityroom.com/games/ith', 'date' => '2017-11-19'],
                ['name' => 'HazardLine', 'href' => 'https://unityroom.com/games/hazardline', 'date' => '2017-07-29'],
            ],
        ],
        [
            'title' => 'Game / AMX Mod X',
            'source' => 'GitHub',
            'orderNote' => '代表作順',
            'items' => [
                ['name' => 'Laser Tripmine Entity', 'href' => 'https://github.com/AoiKagase/Amxx-Laser-TripMine-Entity', 'type' => 'Plugin'],
                ['name' => 'Revive Kit', 'href' => 'https://github.com/AoiKagase/Amxx-ReviveKit', 'type' => 'Plugin'],
                ['name' => 'Death Camera (HLDM)', 'href' => 'https://github.com/AoiKagase/Amxx-HLDM-DeathCamera', 'type' => 'Plugin'],
                ['name' => 'Music Menu Advance', 'href' => 'https://github.com/AoiKagase/Amxx-MusicMenuAdvance', 'type' => 'Plugin'],
                ['name' => 'Player Status in DB', 'href' => 'https://github.com/AoiKagase/Amxx-PSD', 'type' => 'Plugin'],
                ['name' => 'Module: Redis', 'href' => 'https://github.com/AoiKagase/Amxx-Module-Redis', 'type' => 'Module'],
            ],
            'moreHref' => 'https://github.com/AoiKagase',
        ],
        [
            'title' => 'Software & Libraries',
            'source' => 'GitHub',
            'orderNote' => '登録日順',
            'items' => [
                ['name' => 'CreditSummary', 'href' => 'https://github.com/AoiKagase/CreditSummary', 'date' => '2026-07-10'],
                ['name' => 'Strata-PVR', 'href' => 'https://github.com/AoiKagase/Strata-PVR', 'date' => '2026-07-08'],
                ['name' => 'FlacEncoder', 'href' => 'https://github.com/AoiKagase/FlacEncoder', 'date' => '2026-05-01'],
                ['name' => 'AlacEncoder', 'href' => 'https://github.com/AoiKagase/AlacEncoder', 'date' => '2026-05-01'],
                ['name' => 'SRLAEncoder', 'href' => 'https://github.com/AoiKagase/SRLAEncoder', 'date' => '2026-04-24'],
                ['name' => 'X-Ark_SkinCreator', 'href' => 'https://github.com/AoiKagase/X-Ark_SkinCreator', 'date' => '2026-04-09'],
                ['name' => 'DLStoSF2', 'href' => 'https://github.com/AoiKagase/DLStoSF2', 'date' => '2026-04-09'],
                ['name' => 'X-Ark_MIDI_ENGINE', 'href' => 'https://github.com/AoiKagase/X-Ark_MIDI_ENGINE', 'date' => '2026-04-07'],
                ['name' => 'KoboMangaScraper', 'href' => 'https://github.com/AoiKagase/KoboMangaScraper', 'date' => '2025-05-29'],
                ['name' => 'FMOD-PLUGINS', 'href' => 'https://github.com/AoiKagase/FMOD-PLUGINS', 'date' => '2022-04-06'],
                ['name' => 'MediaPlayer-X-Ark', 'href' => 'https://github.com/AoiKagase/MediaPlayer-X-Ark', 'date' => '2022-03-24'],
            ],
        ],
        [
            'title' => 'Comic / Pixiv',
            'source' => 'Pixiv',
            'orderNote' => 'シリーズ',
            'items' => [
                ['name' => 'Pixiv漫画シリーズ', 'href' => 'https://www.pixiv.net/user/220449/series/338402'],
            ],
        ],
        [
            'title' => 'Unpublished Works',
            'source' => 'Private',
            'orderNote' => '未公開',
            'items' => [
                ['name' => 'BookVault', 'type' => '未公開'],
                ['name' => 'KoboTracker', 'type' => '未公開'],
                ['name' => 'Milkshape3D_MCP', 'type' => '未公開'],
                ['name' => 'HazardLine Remastered', 'type' => '未公開'],
            ],
        ],
    ],
    'activityCategories' => [
        ['label' => 'イラスト', 'activities' => [
            ['label' => 'Pixiv', 'href' => 'https://www.pixiv.net/users/220449', 'icon' => '/img/icon-pixiv.svg'],
        ]],
        ['label' => '動画', 'activities' => [
            ['label' => 'YouTube', 'href' => 'https://www.youtube.com/@AoiKagase', 'icon' => '/img/icon-yt.svg'],
            ['label' => 'Twitch', 'href' => 'https://www.twitch.tv/aoikagase', 'icon' => '/img/icon-twitch.svg'],
            ['label' => 'VidiTube (PeerTube)', 'href' => 'https://viditube.site/a/aoikagase/video-channels', 'icon' => '/img/icon-pt.svg'],
        ]],
        ['label' => '音楽', 'activities' => [
            ['label' => 'SoundCloud', 'href' => 'https://soundcloud.com/g7efcbysnvbr', 'icon' => '/img/icon-soundcloud.svg'],
        ]],
        ['label' => '開発', 'activities' => [
            ['label' => 'GitHub', 'href' => 'https://github.com/AoiKagase', 'icon' => '/img/icon-github.svg'],
            ['label' => 'Unityroom', 'href' => 'https://unityroom.com/users/9qnwx2fb6rpushl08gvd', 'icon' => '/img/icon-unityroom.png'],
            ['label' => 'AlliedModders', 'href' => 'https://forums.alliedmods.net/member.php?u=1687', 'icon' => '/img/icon-am.jpg'],
            ['label' => 'Vector', 'href' => 'https://www.vector.co.jp/vpack/browse/person/an043659.html', 'icon' => '/img/icon-vector.ico'],
        ]],
        ['label' => 'ゲーム', 'activities' => [
            ['label' => 'Steam', 'href' => 'https://steamcommunity.com/id/AoiKagase/', 'icon' => '/img/icon-steam.svg'],
        ]],
    ],
    'services' => [
        ['label' => 'Blog PSO2', 'href' => 'https://ngs.aokaga.work'],
        ['label' => 'FOCALORUS-MC WIKI', 'href' => 'https://mcwiki.aokaga.work/'],
        ['label' => 'FEDIVERSE RELAY SERVER', 'href' => 'https://relay-01.aokaga.work/'],
        ['label' => 'XMPP CHAT SERVER', 'href' => 'https://chat.aokaga.work/'],
        ['label' => 'PAINT CHAT', 'href' => 'https://draw.aokaga.work/'],
    ],
    'updates' => [
        ['date' => '2026-07-23', 'text' => 'サイトデザイン変更'],
        ['date' => '2026-02-28', 'text' => 'バナー追加、サービス追加'],
        ['date' => '2026-02-26', 'text' => '誕生日'],
        ['date' => '2025-09-16', 'text' => 'サイトデザイン変更'],
    ],
    'profile' => [
        ['label' => 'NAME', 'value' => '加賀瀬 葵（かがせ あおい） / AoiKagase / Aoi.Kagase'],
        ['label' => 'HOME', 'value' => 'JAPAN'],
        ['label' => 'BIRTHDAY', 'value' => '02.26'],
        ['label' => 'FAVORITE', 'value' => 'DREAM WORLD'],
        ['label' => 'HOBBY', 'value' => 'GAME, MANGA, ANIME, PROGRAMMING (MODDER)'],
        ['label' => 'PERSONALITY', 'value' => 'CONTRARIAN'],
        ['label' => 'PG SKILLS', 'value' => 'PHP, VB6, C#, C/C++, COBOL, JAVA, PAWN'],
    ],
    'qualifications' => [
        '日商簿記3級（100点）',
        '国家資格 初級システムアドミニストレータ',
        '国家資格 基本情報技術者',
        '国家資格 ソフトウェア開発技術者',
        '文部科学省後援 ビジネス能力検定（B-Ken）3級',
        '文部科学省後援 情報検定（J検）情報活用試験 2級',
        '文部科学省後援 情報検定（J検）情報システム試験 基本スキル',
        '文部科学省後援 情報検定（J検）情報システム試験 システムデザインスキル',
        '文部科学省後援 情報検定（J検）情報システム試験 プログラマ認定',
    ],
    'machines' => [
        ['name' => 'STINGER', 'summary' => 'Main PC', 'items' => [['M/B', 'ASRock X570 Steel Legend'], ['CPU', 'AMD Ryzen 7 5700X'], ['RAM', '64GB DDR4-3200'], ['GPU', 'ASRock SteelLegend Radeon RX7700XT / 玄人志向 RX550'], ['STORAGE', 'M.2 SSD 500GB + 1TB, HDD 2TB ×2 RAID0, SSD 2TB'], ['OS', 'Windows 11 Pro'], ['REMARKS', 'Main PC']]],
        ['name' => 'PATRIOT', 'summary' => 'Main Server', 'items' => [['TYPE', 'Express5800/T110g-S'], ['CPU', 'Xeon E3-1275L v3'], ['RAM', '32GB DDR3 ECC-UDIMM'], ['STORAGE', 'LSI MR9272-8i / SAS 600GB ×2 RAID1'], ['OS', 'Proxmox VE 9.1.5'], ['REMARKS', 'Main Server']]],
        ['name' => 'SKYBOLT', 'summary' => 'Main Server', 'inactive' => true, 'items' => [['M/B', 'BIOSTAR X370GT7'], ['CPU', 'AMD Ryzen 7 3700X'], ['RAM', '32GB DDR4'], ['GPU', '玄人志向 GeForce GT710'], ['STORAGE', 'M.2 SSD 500GB, HDD 150GB + 2TB（録画用）'], ['OS', 'ESXi 7.2'], ['REMARKS', 'Main Server']]],
        ['name' => 'HELLFIRE', 'summary' => '1st File Server', 'items' => [['M/B', 'ASUS P8C WS'], ['CPU', 'Intel Xeon E3-1230 V2'], ['RAM', '12GB DDR3'], ['GPU', 'ASUS Radeon HD5450'], ['STORAGE', 'USB 32GB, HDD 8TB ×4 + 16TB, HDD 12TB ×4'], ['OS', 'Xigma NAS'], ['REMARKS', '1st File Server']]],
        ['name' => 'JAVELIN', 'summary' => '2nd File Server', 'items' => [['TYPE', 'HP ProLiant Microserver G7 N54L'], ['CPU', 'AMD TurionII Neo N54L'], ['RAM', '4GB DDR3'], ['GPU', 'AMD RS78SE/SB820M Chipset'], ['STORAGE', 'USB 8GB, HDD 3TB ×4'], ['OS', 'OpenMediaVault'], ['REMARKS', '2nd File Server（現在未使用）']]],
        ['name' => 'SIDEWINDER', 'summary' => 'Notebook PC', 'items' => [['TYPE', 'Lenovo ThinkPad E15 Gen4 (21ED)'], ['CPU', 'AMD Ryzen 7 5825U'], ['RAM', '16GB DDR4'], ['GPU', 'AMD Radeon Graphics'], ['STORAGE', 'M.2 SSD 256GB'], ['OS', 'Windows 11 Pro'], ['REMARKS', 'ノートPC、週末に実家で利用']]],
        ['name' => 'REDEYE', 'summary' => 'Legacy Notebook', 'items' => [['CPU', 'Intel Core i5-2520M'], ['RAM', '8GB ×2 DDR3'], ['GPU', 'Onboard'], ['STORAGE', 'SSD 500GB'], ['OS', 'Xubuntu'], ['REMARKS', '旧ゲーム用ノートPC。稼働していないため詳細不明。']]],
        ['name' => 'MacBook Air 2014', 'summary' => 'Retired', 'items' => [['TYPE', 'MacBook Air 2014'], ['REMARKS', '産業廃棄物']]],
    ],
    'linksNote' => '名前はSNSから。敬称略。無断リンクのため、問題があれば削除します。',
    'links' => [
        ['@3211', 'https://portfolio.3211.jp/'], ['@^Kur0den\\d{4}$', 'https://www.kur0den.net/'], ['@相戸ゆづな', 'https://dg.ariestechgarden.com/Home'], ['@村雲るね', 'https://renem2185.github.io/'], ['@モリーオ', 'https://t2arc.net/'], ['@Charlie Root', 'https://hakurei.win/'], ['@SyoBoN', 'https://syobon.net/'], ['@夏見 馨', 'https://natumi.tkngh.jp/'], ['@naru', 'https://v4.likids.info/'], ['@JJ1GUJ', 'https://jj1guj.net/'], ['@Si-rubber', 'https://long-long-a-ghost.com/'], ['@しーちゃ', 'https://c-cha.cc/'], ['@てく野', 'https://t3tekuno.neocities.org/'], ['@サンセット', 'https://sunset0916.net/'], ['@おきん', 'https://www.okin-jp.net/'], ['@にせねこ', 'https://nixeneko.hatenablog.com/'], ['@paku', 'https://skyizwhite.dev/'], ['@いろは', 'https://strelka145.github.io/iroha.github.io/'], ['@菱来', 'https://hiira.dev/'], ['@snake21jpn', 'https://rtdat.com/'], ['@Rikuoh Tsujitani', 'https://riq0h.jp/'], ['@しろは', 'https://eth0.jp/'], ['@信濃眞伊', 'https://shinanomai.xyz/'], ['@デジタルかめランド(Shorty)', 'https://dkl.jp/'], ['@敷島ロイ', 'https://roi.3.5mbps.net/'], ['@ふうせん🎈', 'https://www.fusenstage.com/'], ['@おだら', 'https://www.s3-odara.net/'], ['@まっさん', 'https://arekorebibouroku.hateblo.jp/'],
    ],
];
