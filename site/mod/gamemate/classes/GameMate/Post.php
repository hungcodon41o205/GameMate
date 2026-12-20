<?php
namespace GameMate;

final class Post extends \ElggObject {
    protected function initializeAttributes() {
        parent::initializeAttributes();
        $this->attributes['subtype'] = 'gm_post';
    }

    public function active(): bool {
        return $this->gm_state === 'open' && (int) $this->starts_at > time();
    }

    public function mine(): bool {
        return (int) $this->owner_guid === elgg_get_logged_in_user_guid();
    }

    public function link(): string {
        return elgg_generate_url('view:object:gm_post', ['guid' => $this->guid]);
    }

    public function localTime(): \DateTimeImmutable {
        return (new \DateTimeImmutable('@' . $this->starts_at))->setTimezone(Recruitment::zone());
    }
}
