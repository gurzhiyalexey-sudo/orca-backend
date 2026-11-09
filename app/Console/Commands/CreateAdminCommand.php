<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:admin {--email= : Email администратора}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Создать учетную запись администратора ORCA';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('--- Создание учетной записи администратора ORCA ---');

        $email = $this->option('email') ?: $this->ask('Email администратора');

        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email'],
        ]);

        if ($validator->fails()) {
            $this->error('Некорректный email: ' . $validator->errors()->first('email'));
            return Command::FAILURE;
        }

        $email = strtolower(trim($email));

        $existingUser = User::where('email', $email)->first();
        if ($existingUser) {
            if (!$this->confirm("Пользователь с email '{$email}' уже существует. Сделать его администратором и обновить пароль?")) {
                $this->info('Отменено.');
                return Command::SUCCESS;
            }
        }

        $name = $existingUser ? $existingUser->name : $this->ask('Имя администратора', 'Admin');

        // Input password with hidden echo
        $password = $this->secret('Пароль администратора (ввод не отображается)');

        if (empty($password)) {
            $this->error('Пароль не может быть пустым!');
            return Command::FAILURE;
        }

        if (strlen($password) < 6) {
            $this->error('Пароль должен содержать минимум 6 символов!');
            return Command::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'is_admin' => true,
            ]
        );

        $this->info("Администратор '{$user->name}' ({$user->email}) успешно создан/обновлен!");
        return Command::SUCCESS;
    }
}

