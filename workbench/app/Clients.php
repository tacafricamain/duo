<?php

declare(strict_types=1);

namespace Workbench\App;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

/** Invented people for the example screens. */
final class Clients
{
    private const array NAMES = [
        'Ngozi Okafor', 'Tunde Bakare', 'Ẹniọlá Adéṣínà', 'Amara Nwosu', 'Yusuf Danladi', 'Chidera Eze', 'Halima Sule',
        'Marta Kowalska', 'Daniel Osei', 'Zainab Ibrahim', 'Oluwatobiloba Ayodele-Fashola', 'Grace Mensah', 'Peter Lindqvist',
    ];

    /** @return LengthAwarePaginator<int, array{name: string, phone: string, status: string, tone: ?string, next: string, balance: string}> */
    public static function page(int $perPage = 8): LengthAwarePaginator
    {
        $rows = array_map(fn (int $index): array => [
            'name' => self::NAMES[$index % count(self::NAMES)],
            'phone' => sprintf('0803 555 %04d', 1200 + $index * 37),
            'status' => ['Active', 'Awaiting forms', 'Active', 'Paused', 'Payment due'][$index % 5],
            'tone' => ['success', 'warning', 'success', null, 'error'][$index % 5],
            'next' => sprintf('2026-%02d-%02d', 1 + $index % 12, 3 + $index % 25),
            'balance' => '₦'.number_format(($index * 12500) % 90000),
        ], range(0, 41));

        $page = Paginator::resolveCurrentPage();

        return (new LengthAwarePaginator(array_slice($rows, ($page - 1) * $perPage, $perPage), count($rows), $perPage, $page, ['path' => request()->url()]))->withQueryString();
    }

    /** @return array<string, string> */
    public static function states(): array
    {
        $names = ['Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno', 'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Ọ̀ṣun', 'Ọ̀yọ́', 'Plateau', 'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara', 'Federal Capital Territory'];

        return array_combine($names, $names);
    }
}
