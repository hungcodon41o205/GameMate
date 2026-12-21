<?php
// Run from the project root after installing Elgg.
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__ . '/site/vendor/autoload.php';
\Elgg\Application::start();
$db = _elgg_services()->db;
$conn = $db->getConnection('write');
$entities = $db->prefix . 'entities';
$table = $db->prefix . 'gm_applications';
$type = $conn->fetchAssociative("SHOW COLUMNS FROM $entities LIKE 'guid'")['Type'];
if (!preg_match('/^(?:big)?int(?:\(\d+\))?(?: unsigned)?$/i', $type)) {
    throw new RuntimeException('Unsupported Elgg GUID type');
}
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $table (
    post_guid $type NOT NULL,
    applicant_guid $type NOT NULL,
    position_key VARCHAR(32) NOT NULL,
    message VARCHAR(300) NOT NULL,
    status ENUM('pending','accepted','rejected','withdrawn','removed','closed') NOT NULL,
    created_at BIGINT NOT NULL,
    updated_at BIGINT NOT NULL,
    PRIMARY KEY (post_guid, applicant_guid),
    INDEX by_status (post_guid,status),
    INDEX by_applicant (applicant_guid,updated_at),
    FOREIGN KEY (post_guid) REFERENCES $entities(guid) ON DELETE CASCADE,
    FOREIGN KEY (applicant_guid) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "GameMate applications ready\n";
$alerts = $db->prefix . 'gm_alerts';
$ratings = $db->prefix . 'gm_ratings';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $alerts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, post_guid $type NOT NULL,
 recipient $type NOT NULL, actor $type NOT NULL, kind VARCHAR(24) NOT NULL,
 created_at BIGINT NOT NULL, seen TINYINT NOT NULL DEFAULT 0,
 INDEX inbox(recipient,seen,id),
 FOREIGN KEY (post_guid) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY (recipient) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY (actor) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $ratings (
 post_guid $type NOT NULL, author $type NOT NULL, target $type NOT NULL,
 stars TINYINT NOT NULL, review VARCHAR(300) NOT NULL, created_at BIGINT NOT NULL,
 PRIMARY KEY(post_guid,author,target), INDEX by_player(target,created_at),
 FOREIGN KEY (post_guid) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY (author) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY (target) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "GameMate notifications and ratings ready\n";
$clans = $db->prefix . 'gm_clans';
$members = $db->prefix . 'gm_clan_members';
$wall = $db->prefix . 'gm_wall';
$aliases = $db->prefix . 'gm_aliases';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $clans (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, game VARCHAR(24) NOT NULL,
 name VARCHAR(48) NOT NULL, owner $type NOT NULL, recruiting TINYINT NOT NULL DEFAULT 1,
 UNIQUE KEY(game,name), FOREIGN KEY(owner) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $members (
 clan BIGINT UNSIGNED NOT NULL, player $type NOT NULL, PRIMARY KEY(clan,player),
 FOREIGN KEY(clan) REFERENCES $clans(id) ON DELETE CASCADE,
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $wall (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, game VARCHAR(24) NOT NULL,
 author $type NOT NULL, body VARCHAR(1500) NOT NULL, created_at BIGINT NOT NULL,
 parent BIGINT UNSIGNED NULL, clan BIGINT UNSIGNED NULL, INDEX feed(game,parent,id),
 FOREIGN KEY(author) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY(parent) REFERENCES $wall(id) ON DELETE CASCADE,
 FOREIGN KEY(clan) REFERENCES $clans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $aliases (
 owner $type NOT NULL, player $type NOT NULL, nickname VARCHAR(32) NOT NULL, PRIMARY KEY(owner,player),
 FOREIGN KEY(owner) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->executeStatement("ALTER TABLE $members ADD COLUMN IF NOT EXISTS tier VARCHAR(10) NOT NULL DEFAULT 'new'");
$chat = $db->prefix . 'gm_clan_chat';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $chat (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, clan BIGINT UNSIGNED NOT NULL,
 author $type NOT NULL, body TEXT NOT NULL, created_at BIGINT NOT NULL,
 INDEX timeline(clan,id), FOREIGN KEY(clan) REFERENCES $clans(id) ON DELETE CASCADE,
 FOREIGN KEY(author) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->executeStatement("ALTER TABLE $clans ADD COLUMN IF NOT EXISTS approval TINYINT NOT NULL DEFAULT 0, ADD COLUMN IF NOT EXISTS notice VARCHAR(500) NOT NULL DEFAULT ''");
$conn->executeStatement("ALTER TABLE $chat ADD COLUMN IF NOT EXISTS quote VARCHAR(240) NOT NULL DEFAULT ''");
$requests=$db->prefix.'gm_clan_requests';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $requests (
 clan BIGINT UNSIGNED NOT NULL, player $type NOT NULL, created_at BIGINT NOT NULL,
 PRIMARY KEY(clan,player), FOREIGN KEY(clan) REFERENCES $clans(id) ON DELETE CASCADE,
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$media=$db->prefix.'gm_media';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $media (
 scope VARCHAR(16) NOT NULL, ref BIGINT UNSIGNED NOT NULL, mime VARCHAR(40) NOT NULL, payload MEDIUMBLOB NOT NULL,
 PRIMARY KEY(scope,ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$reactions=$db->prefix.'gm_reactions';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $reactions (
 post $type NOT NULL, player $type NOT NULL, emoji VARCHAR(16) NOT NULL, PRIMARY KEY(post,player),
 FOREIGN KEY(post) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->executeStatement("ALTER TABLE $alerts ADD COLUMN IF NOT EXISTS context_id BIGINT UNSIGNED NOT NULL DEFAULT 0");
$voiceTable=$db->prefix.'gm_voice';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $voiceTable (
 id CHAR(32) PRIMARY KEY, caller BIGINT UNSIGNED NOT NULL, callee BIGINT UNSIGNED NOT NULL,
 offer TEXT NOT NULL, answer TEXT NULL, expires BIGINT NOT NULL,
 seen_a BIGINT NOT NULL DEFAULT 0,seen_b BIGINT NOT NULL DEFAULT 0,
 INDEX(caller),INDEX(callee),INDEX(expires)
) ENGINE=InnoDB");

$presence=$db->prefix.'gm_presence';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $presence (
 player $type PRIMARY KEY, active BIGINT NOT NULL, typing VARCHAR(48) NOT NULL DEFAULT '', until_time BIGINT NOT NULL DEFAULT 0,
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("ALTER TABLE $chat ADD COLUMN IF NOT EXISTS edited TINYINT NOT NULL DEFAULT 0, ADD COLUMN IF NOT EXISTS recalled TINYINT NOT NULL DEFAULT 0, ADD COLUMN IF NOT EXISTS pinned TINYINT NOT NULL DEFAULT 0, ADD COLUMN IF NOT EXISTS parent_id BIGINT UNSIGNED NOT NULL DEFAULT 0");
$hidden=$db->prefix.'gm_room_hidden';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $hidden (
 player $type NOT NULL, mid BIGINT UNSIGNED NOT NULL, PRIMARY KEY(player,mid),
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY(mid) REFERENCES $chat(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->executeStatement("ALTER TABLE $members ADD COLUMN IF NOT EXISTS deputy TINYINT NOT NULL DEFAULT 0");
$conn->executeStatement("ALTER TABLE $chat ADD COLUMN IF NOT EXISTS channel VARCHAR(10) NOT NULL DEFAULT 'all'");

$lobby=$db->prefix.'gm_lobby';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $lobby (
 post $type NOT NULL, player $type NOT NULL, role_key VARCHAR(64) NOT NULL, ready TINYINT NOT NULL DEFAULT 0,
 launch BIGINT NOT NULL DEFAULT 0, PRIMARY KEY(post,player),
 FOREIGN KEY(post) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_invites (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, scope VARCHAR(8) NOT NULL, ref BIGINT UNSIGNED NOT NULL,
 sender $type NOT NULL, recipient $type NOT NULL, created_at BIGINT NOT NULL,
 UNIQUE(scope,ref,recipient), INDEX(recipient,created_at),
 FOREIGN KEY(sender) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY(recipient) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_lobby_chat (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, post $type NOT NULL, author $type NOT NULL,
 body VARCHAR(500) NOT NULL, created_at BIGINT NOT NULL, INDEX(post,id),
 FOREIGN KEY(post) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY(author) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_tactics (
 post $type PRIMARY KEY, body VARCHAR(500) NOT NULL,
 FOREIGN KEY(post) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_rewards (
 player $type NOT NULL, code VARCHAR(64) NOT NULL, coins INT NOT NULL DEFAULT 0, xp INT NOT NULL DEFAULT 0,
 equipped VARCHAR(20) DEFAULT NULL, bio VARCHAR(140) NOT NULL DEFAULT '', created_at BIGINT NOT NULL,
 PRIMARY KEY(player,code), UNIQUE(player,equipped),
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_wall_marks (
 entry BIGINT UNSIGNED NOT NULL, player $type NOT NULL, kind VARCHAR(16) NOT NULL,
 created_at BIGINT NOT NULL, PRIMARY KEY(entry,player,kind), INDEX personal(player,kind,entry),
 FOREIGN KEY(entry) REFERENCES $wall(id) ON DELETE CASCADE,
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$activities=$db->prefix.'gm_activities';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $activities (
 entry BIGINT UNSIGNED PRIMARY KEY, mode VARCHAR(10) NOT NULL, deadline BIGINT NOT NULL,
 choices TEXT NOT NULL, capacity INT NOT NULL, closed TINYINT NOT NULL DEFAULT 0,
 FOREIGN KEY(entry) REFERENCES $wall(id) ON DELETE CASCADE, INDEX agenda(mode,deadline)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_responses (
 entry BIGINT UNSIGNED NOT NULL, player $type NOT NULL, selection INT NOT NULL,
 PRIMARY KEY(entry,player), INDEX personal(player,entry),
 FOREIGN KEY(entry) REFERENCES $activities(entry) ON DELETE CASCADE,
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_channels (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, clan BIGINT UNSIGNED NOT NULL,
 name VARCHAR(36) NOT NULL, tier VARCHAR(12) NOT NULL, readonly_mode TINYINT NOT NULL,
 UNIQUE(clan,name), FOREIGN KEY(clan) REFERENCES $clans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$circles=$db->prefix.'gm_circles';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $circles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, owner $type NOT NULL,name VARCHAR(50) NOT NULL,
 FOREIGN KEY(owner) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_circle_members (
 room BIGINT UNSIGNED NOT NULL,player $type NOT NULL, PRIMARY KEY(room,player),
 FOREIGN KEY(room) REFERENCES $circles(id) ON DELETE CASCADE,FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_circle_chat (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,room BIGINT UNSIGNED NOT NULL,author $type NOT NULL,
 body TEXT NOT NULL,created_at BIGINT NOT NULL,INDEX(room,id),
 FOREIGN KEY(room) REFERENCES $circles(id) ON DELETE CASCADE,FOREIGN KEY(author) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("ALTER TABLE $wall ADD COLUMN IF NOT EXISTS moderated TINYINT NOT NULL DEFAULT 0");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,entry BIGINT UNSIGNED NOT NULL,reporter $type NOT NULL,
 reason VARCHAR(300) NOT NULL,created_at BIGINT NOT NULL, state VARCHAR(16) NOT NULL DEFAULT 'pending',
 reviewer $type NULL, reviewed BIGINT NULL, UNIQUE(entry,reporter), INDEX(state,id),
 FOREIGN KEY(entry) REFERENCES $wall(id) ON DELETE CASCADE, FOREIGN KEY(reporter) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$cups=$db->prefix.'gm_cups';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $cups (
 entry BIGINT UNSIGNED PRIMARY KEY, slots INT NOT NULL, starts BIGINT NOT NULL, rules VARCHAR(500) NOT NULL,
 state VARCHAR(12) NOT NULL DEFAULT 'open', bracket TEXT NOT NULL,
 FOREIGN KEY(entry) REFERENCES $wall(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_squads (
 entry BIGINT UNSIGNED NOT NULL, captain $type NOT NULL, name VARCHAR(48) NOT NULL, roster VARCHAR(350) NOT NULL,
 PRIMARY KEY(entry,captain), UNIQUE(entry,name),
 FOREIGN KEY(entry) REFERENCES $cups(entry) ON DELETE CASCADE,
 FOREIGN KEY(captain) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_clip_votes (
 entry BIGINT UNSIGNED NOT NULL, player $type NOT NULL, PRIMARY KEY(entry,player),
 FOREIGN KEY(entry) REFERENCES $wall(id) ON DELETE CASCADE,
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_preferences (
 player $type PRIMARY KEY, mode VARCHAR(16) NOT NULL DEFAULT 'online', note VARCHAR(100) NOT NULL DEFAULT '',
 game VARCHAR(24) NOT NULL DEFAULT '', audience VARCHAR(12) NOT NULL DEFAULT 'friends',
 expires BIGINT NOT NULL DEFAULT 0, muted VARCHAR(160) NOT NULL DEFAULT '',
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_saved_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, player $type NOT NULL, scope VARCHAR(8) NOT NULL,
 mid BIGINT UNSIGNED NOT NULL, created_at BIGINT NOT NULL, remind_at BIGINT NOT NULL DEFAULT 0,
 UNIQUE(player,scope,mid), INDEX due(player,remind_at),
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$roles=$db->prefix.'gm_roles';
$polls=$db->prefix.'gm_polls';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $roles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, clan BIGINT UNSIGNED NOT NULL, label VARCHAR(36) NOT NULL,
 rights VARCHAR(100) NOT NULL, UNIQUE(clan,label), UNIQUE(clan,id),
 FOREIGN KEY(clan) REFERENCES $clans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_assignments (
 clan BIGINT UNSIGNED NOT NULL, player $type NOT NULL, role_id BIGINT UNSIGNED NOT NULL, PRIMARY KEY(clan,player),
 FOREIGN KEY(clan,player) REFERENCES $members(clan,player) ON DELETE CASCADE,
 FOREIGN KEY(clan,role_id) REFERENCES $roles(clan,id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $polls (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, space VARCHAR(120) NOT NULL, author $type NOT NULL,
 question VARCHAR(160) NOT NULL, choices TEXT NOT NULL, created BIGINT NOT NULL, closed TINYINT NOT NULL DEFAULT 0,
 INDEX(space,id), FOREIGN KEY(author) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_votes (
 poll BIGINT UNSIGNED NOT NULL, player $type NOT NULL, choice TINYINT NOT NULL, PRIMARY KEY(poll,player),
 FOREIGN KEY(poll) REFERENCES $polls(id) ON DELETE CASCADE, FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_discussion (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, space VARCHAR(120) NOT NULL, author $type NOT NULL,
 body TEXT NOT NULL, created BIGINT NOT NULL, INDEX(space,id), FOREIGN KEY(author) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$assign=$db->prefix.'gm_assignments';
$conn->executeStatement("ALTER TABLE $roles ADD COLUMN IF NOT EXISTS badge VARCHAR(24) NOT NULL DEFAULT 'cyan'");
if (count($conn->fetchAllAssociative("SHOW INDEX FROM $assign WHERE Key_name='PRIMARY'"))===2)
 $conn->executeStatement("ALTER TABLE $assign DROP PRIMARY KEY, ADD PRIMARY KEY(clan,player,role_id)");
$agenda=$db->prefix.'gm_agenda';
$conn->executeStatement("CREATE TABLE IF NOT EXISTS $agenda (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, clan BIGINT UNSIGNED NOT NULL, title VARCHAR(120) NOT NULL, author $type NOT NULL,
 starts BIGINT NOT NULL, cancelled TINYINT NOT NULL DEFAULT 0, INDEX(clan,starts),
 FOREIGN KEY(clan) REFERENCES $clans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_rsvp (
 meeting BIGINT UNSIGNED NOT NULL, player $type NOT NULL, reminded TINYINT NOT NULL DEFAULT 0,
 PRIMARY KEY(meeting,player),INDEX(player,reminded),
 FOREIGN KEY(meeting) REFERENCES $agenda(id) ON DELETE CASCADE, FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_audit (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, clan BIGINT UNSIGNED NOT NULL, actor $type NOT NULL,
 detail VARCHAR(400) NOT NULL, created BIGINT NOT NULL, INDEX(clan,id),
 FOREIGN KEY(clan) REFERENCES $clans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_subscriptions (
 player $type NOT NULL, space VARCHAR(120) NOT NULL, root BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(player,space), INDEX(space), FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_chat_marks (
 space VARCHAR(120) NOT NULL, player $type NOT NULL, emoji VARCHAR(16) NOT NULL,
 PRIMARY KEY(space,player,emoji), FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("ALTER TABLE {$db->prefix}gm_circle_chat ADD COLUMN IF NOT EXISTS pinned TINYINT NOT NULL DEFAULT 0");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_unread_marks (
 player $type NOT NULL, scope VARCHAR(8) NOT NULL, mid BIGINT UNSIGNED NOT NULL, room BIGINT UNSIGNED NOT NULL,
 channel VARCHAR(64) NOT NULL, created BIGINT NOT NULL, PRIMARY KEY(player,scope,mid), INDEX(player,scope,room,channel),
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("ALTER TABLE $members ADD COLUMN IF NOT EXISTS alias_name VARCHAR(32) NOT NULL DEFAULT ''");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_passes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, clan BIGINT UNSIGNED NOT NULL, token CHAR(40) NOT NULL UNIQUE,
 expires BIGINT NOT NULL, quota INT NOT NULL, uses INT NOT NULL DEFAULT 0, revoked TINYINT NOT NULL DEFAULT 0,
 FOREIGN KEY(clan) REFERENCES $clans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_penalties (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, clan BIGINT UNSIGNED NOT NULL, player $type NOT NULL,
 actor $type NOT NULL, reason VARCHAR(250) NOT NULL, created BIGINT NOT NULL, expires BIGINT NOT NULL,
 lifted TINYINT NOT NULL DEFAULT 0, INDEX(clan,player,expires),
 FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE,
 FOREIGN KEY(clan) REFERENCES $clans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_rules (
 game VARCHAR(40) NOT NULL, revision INT NOT NULL, author $type NOT NULL, created BIGINT NOT NULL,
 policy TEXT NOT NULL, PRIMARY KEY(game,revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->executeStatement("CREATE TABLE IF NOT EXISTS {$db->prefix}gm_ack (
 game VARCHAR(40) NOT NULL, player $type NOT NULL, revision INT NOT NULL, created BIGINT NOT NULL,
 PRIMARY KEY(game,player), FOREIGN KEY(player) REFERENCES $entities(guid) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
elgg_get_plugin_from_id('friends')?->setSetting('friend_request',1);
