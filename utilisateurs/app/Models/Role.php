<?php
class Role
{
    public static function all()
    {
        return Database::connect()->query('SELECT * FROM role ORDER BY id')->fetchAll();
    }

    public static function find($id)
    {
        $st = Database::connect()->prepare('SELECT * FROM role WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch();
    }

    public static function findByName($nom)
    {
        $st = Database::connect()->prepare('SELECT * FROM role WHERE nom = ?');
        $st->execute([$nom]);
        return $st->fetch();
    }
}
