<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable
{
    protected $table='sys_user';
    protected $primaryKey='user_id';
    const CREATED_AT='create_time';
    const UPDATED_AT='update_time';
    protected $fillable=['user_name','nick_name','email'];
    protected $hidden=['password'];
}
