<?php

namespace App\Timetable;

use App\User;

class TimetableMatcher
{
    /**
     * Сопоставляет ФИО из Excel с пользователями БД.
     *
     * @param string $fio "Иванов Иван Иванович"
     * @return array {
     *     status: 'found'|'ambiguous'|'not_found',
     *     user_id: int|null,
     *     candidates: array<int, array{id, lname, fname, mname, work_title}>
     * }
     */
    public function match($fio)
    {
        $parts = $this->splitFio($fio);

        // 1. Точное совпадение по трём полям (если отчество есть)
        if ($parts['mname'] !== '') {
            $users = User::whereRaw('LOWER(lname) = ?', array($parts['lname']))
                ->whereRaw('LOWER(fname) = ?', array($parts['fname']))
                ->whereRaw('LOWER(mname) = ?', array($parts['mname']))
                ->whereNull('deleted_at')
                ->get();
            if ($users->count() === 1) {
                return $this->found($users->first());
            }
            if ($users->count() > 1) {
                return $this->ambiguous($users);
            }
        }

        // 2. По фамилии + имени (без отчества)
        $users = User::whereRaw('LOWER(lname) = ?', array($parts['lname']))
            ->whereRaw('LOWER(fname) = ?', array($parts['fname']))
            ->whereNull('deleted_at')
            ->get();
        if ($users->count() === 1) {
            return $this->found($users->first());
        }
        if ($users->count() > 1) {
            return $this->ambiguous($users);
        }

        // 3. Если ввели с инициалами ("Иванов И.И.") — по фамилии + первой букве имени
        if ($parts['fname'] !== '' && mb_strlen($parts['fname'], 'UTF-8') === 1) {
            $users = User::whereRaw('LOWER(lname) = ?', array($parts['lname']))
                ->whereRaw('LOWER(SUBSTRING(fname, 1, 1)) = ?', array($parts['fname']))
                ->whereNull('deleted_at')
                ->get();
            if ($users->count() === 1) {
                return $this->found($users->first());
            }
            if ($users->count() > 1) {
                return $this->ambiguous($users);
            }
        }

        return array(
            'status'     => 'not_found',
            'user_id'    => null,
            'candidates' => array(),
        );
    }

    /**
     * Разбивает "Иванов Иван Иванович" на lname/fname/mname.
     * Поддерживает "Иванов И.И.", "Иванов И.", "Иванов".
     */
    private function splitFio($fio)
    {
        $fio = trim(preg_replace('/\s+/u', ' ', $fio));
        $parts = explode(' ', $fio);

        $lname = isset($parts[0]) ? $this->norm($parts[0]) : '';
        $fname = isset($parts[1]) ? $this->norm($parts[1]) : '';
        $mname = isset($parts[2]) ? $this->norm($parts[2]) : '';

        // Убираем точки из инициалов
        $fname = str_replace('.', '', $fname);
        $mname = str_replace('.', '', $mname);

        return array('lname' => $lname, 'fname' => $fname, 'mname' => $mname);
    }

    private function norm($s)
    {
        $s = mb_strtolower(trim($s), 'UTF-8');
        return str_replace('ё', 'е', $s);
    }

    private function found($user)
    {
        return array(
            'status'     => 'found',
            'user_id'    => $user->id,
            'candidates' => array($this->candidate($user)),
        );
    }

    private function ambiguous($users)
    {
        $candidates = array();
        foreach ($users as $u) {
            $candidates[] = $this->candidate($u);
        }
        return array(
            'status'     => 'ambiguous',
            'user_id'    => null,
            'candidates' => $candidates,
        );
    }

    private function candidate($user)
    {
        return array(
            'id'         => $user->id,
            'lname'      => $user->lname,
            'fname'      => $user->fname,
            'mname'      => $user->mname,
            'work_title' => isset($user->work_title) ? $user->work_title : null,
        );
    }
}