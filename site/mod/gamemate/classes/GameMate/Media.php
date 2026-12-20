<?php
namespace GameMate;

final class Media {
    public static function attached(string $field='media'): bool {
        return ($_FILES[$field]['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
    }

    public static function store(string $scope,int $ref,string $field='media',?array $copy=null): void {
        if ($copy!==null) {
            if ($copy) Hub::db()->insert(Hub::table('media'),['scope'=>$scope,'ref'=>$ref,'mime'=>$copy['mime'],'payload'=>$copy['payload']]);
            return;
        }
        if (!self::attached($field)) return;
        $f=$_FILES[$field];
        if ($f['error']!==UPLOAD_ERR_OK || $f['size']>2097152 || !is_uploaded_file($f['tmp_name'])) {
            throw new \DomainException('Không tải được tệp. Giới hạn 2 MB.');
        }
        $path=$f['tmp_name'];
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (in_array($mime,['image/png','image/jpeg','image/webp'],true)) {
            $size=@getimagesize($path);
            if (!$size || $size[0]*$size[1]>16000000 || $size['mime']!==$mime) throw new \DomainException('Ảnh không hợp lệ hoặc quá 16 megapixel.');
        } elseif (!in_array($scope,['feed','clip'],true) || !in_array($mime,['video/mp4','video/webm'],true)) {
            throw new \DomainException('Chọn ảnh PNG, JPG, WebP hoặc video MP4/WebM cho bảng tin.');
        }
        if ($scope==='clip' && !str_starts_with($mime,'video/')) throw new \DomainException('Highlight chỉ nhận video MP4 hoặc WebM.');
        $table=Hub::table('media');
        Hub::db()->executeStatement("INSERT INTO $table(scope,ref,mime,payload) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE mime=VALUES(mime),payload=VALUES(payload)",[$scope,$ref,$mime,file_get_contents($path)]);
    }

    public static function url(string $scope,int $id): string {
        return elgg_generate_url('gamemate:media',['scope'=>$scope,'ref'=>$id]);
    }

    public static function type(string $scope,int $id): string {
        return (string)Hub::db()->fetchOne('SELECT mime FROM '.Hub::table('media').' WHERE scope=? AND ref=?',[$scope,$id]);
    }

    public static function show(string $scope,int $id): string {
        $type=self::type($scope,$id);
        if (!$type) return '';
        $src=self::url($scope,$id);
        return str_starts_with($type,'video/') ? "<video class='gm-asset' controls preload='metadata' src='$src'></video>" :
            "<a href='$src' target='_blank' rel='noopener'><img class='gm-asset' src='$src' alt='Ảnh đính kèm'></a>";
    }

    public function __invoke(\Elgg\Request $request) {
        $scope=$request->getParam('scope');
        $ref=(int)$request->getParam('ref');
        $uid=elgg_get_logged_in_user_guid();
        $db=Hub::db();
        $ok=match($scope) {
            'clip'=>$uid && $db->fetchOne('SELECT id FROM '.Hub::table('wall').' WHERE id=? AND moderated=0',[$ref]),
            'cover'=>$uid && get_user($ref),
            'feed'=>get_entity($ref) instanceof \ElggWire,
            'avatar','banner'=>$uid && $db->fetchOne('SELECT id FROM '.Hub::table('clans').' WHERE id=?',[$ref]),
            'group'=>$uid && Archive::resolve('group',$ref),
            'room'=>$uid && ($msg=$db->fetchAssociative('SELECT clan,channel FROM '.Hub::table('clan_chat').' WHERE id=? AND recalled=0',[$ref])) && Archive::resolve('clan',$ref),
            'dm'=>$uid && Archive::resolve('dm',$ref),
            default=>false,
        };
        if (!$ok) throw new \Elgg\Exceptions\Http\GatekeeperException();
        $row=$db->fetchAssociative('SELECT mime,payload FROM '.Hub::table('media').' WHERE scope=? AND ref=?',[$scope,$ref]);
        if (!$row) throw new \Elgg\Exceptions\Http\EntityNotFoundException();
        return elgg_download_response($row['payload'],'gamemate.'.explode('/',$row['mime'])[1],true,[
            'Content-Type'=>$row['mime'],'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store',
        ]);
    }
}
