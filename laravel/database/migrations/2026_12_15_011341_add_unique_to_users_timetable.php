<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddUniqueToUsersTimetable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::table('users_timetable', function (Blueprint $table) {
            $table->unique(['user_id', 'date_record'], 'users_timetable_user_date_unique');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
        Schema::table('users_timetable', function (Blueprint $table) {
            $table->dropUnique('users_timetable_user_date_unique');
        });
    }
}
