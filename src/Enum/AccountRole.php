<?php
declare(strict_types=1);
namespace App\Enum;
enum AccountRole: string { case Member = 'member'; case Librarian = 'librarian'; case Admin = 'admin'; }
