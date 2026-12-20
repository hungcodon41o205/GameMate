<?php
namespace GameMate;

final class GameProfile extends \ElggObject {
    protected function initializeAttributes() {
        parent::initializeAttributes();
        $this->attributes['subtype'] = 'gm_profile';
    }
}
