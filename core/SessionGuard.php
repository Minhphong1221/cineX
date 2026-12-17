<?php
final class SessionGuard
{
    public static function clear(?PDO $db=null): void
    {
        $token=(string)($_SESSION['pending_booking']['hold_token']??'');
        if($db && $token!=='' && !empty($_SESSION['user']['id'])) {
            try {$q=$db->prepare('DELETE FROM seat_holds WHERE Hold_token=? AND User_ID=?');$q->execute([$token,(int)$_SESSION['user']['id']]);}catch(Throwable $e){error_log('CineX release session hold: '.$e->getMessage());}
        }
        unset($_SESSION['user'],$_SESSION['pending_booking'],$_SESSION['last_booking_success']);
    }

    public static function refresh(): bool
    {
        if(empty($_SESSION['user']['id'])) return false;
        $db=Database::getConnection();
        if(!$db) return false;
        $q=$db->prepare('SELECT u.Status,u.Session_version,r.Name AS role FROM users u JOIN roles r ON r.Role_ID=u.Role_ID WHERE u.User_ID=?');
        $q->execute([(int)$_SESSION['user']['id']]);$u=$q->fetch();
        if(!$u || $u['Status']!=='active' || (int)$u['Session_version']!==(int)($_SESSION['user']['session_version']??-1)) {
            self::clear($db);
            $_SESSION['flash']=['type'=>'warning','message'=>'Phiên đăng nhập đã hết hiệu lực hoặc tài khoản đã thay đổi. Vui lòng đăng nhập lại.'];
            return false;
        }
        $_SESSION['user']['role']=$u['role'];
        return true;
    }
}
