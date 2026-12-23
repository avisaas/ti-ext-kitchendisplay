<?php

declare(strict_types=1);

namespace IgniterLabs\KitchenDisplay\Models;

use Igniter\Admin\Models\Status;
use Igniter\Flame\Database\Factories\HasFactory;
use Igniter\Flame\Database\Model;
use Igniter\Local\Models\Concerns\Locationable;
use Igniter\Local\Models\Location;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Support\Collection;

#[Unguarded]
#[Table(name: 'kitchen_displays')]
class KitchenDisplay extends Model
{
    use HasFactory;
    use Locationable;

    public const string LOCATIONABLE_RELATION = 'locations';

    public $timestamps = true;

    public $casts = [
        'menu_categories' => 'array',
        'order_types' => 'array',
        'board_columns' => 'array',
        'hidden_card_fields' => 'array',
    ];

    public $relation = [
        'morphToMany' => [
            'locations' => [Location::class, 'name' => 'locationable'],
        ],
    ];

    public function getBoardColumnsAttribute($value)
    {
        if ($columns = json_decode((string)$value ?: '', true)) {
            return $columns;
        }

        $readyStatusId = static::findDefaultOrderStatusId('Delivery', 4);
        $onHoldStatusId = static::findDefaultOrderStatusId('Pending', 2);

        return [
            [
                'code' => 'new',
                'label' => lang('igniterlabs.kitchendisplay::default.text_board_column_new'),
                'statusId' => setting('default_order_status'),
                'isVisible' => true,
            ],
            [
                'code' => 'preparing',
                'label' => lang('igniterlabs.kitchendisplay::default.text_board_column_preparing'),
                'statusId' => setting('processing_order_status')[0] ?? null,
                'isVisible' => true,
            ],
            [
                'code' => 'ready',
                'label' => lang('igniterlabs.kitchendisplay::default.text_board_column_ready'),
                'statusId' => $readyStatusId,
                'isVisible' => !is_null($readyStatusId),
            ],
            [
                'code' => 'completed',
                'label' => lang('igniterlabs.kitchendisplay::default.text_board_column_completed'),
                'statusId' => setting('completed_order_status')[0] ?? null,
                'isVisible' => true,
            ],
            [
                'code' => 'on-hold',
                'label' => lang('igniterlabs.kitchendisplay::default.text_board_column_on_hold'),
                'statusId' => $onHoldStatusId,
                'isVisible' => !is_null($onHoldStatusId),
            ],
        ];
    }

    /**
     * Find the order status a default board column starts with: the seeded status
     * by name, then by its seeded id. Returns null when neither exists.
     */
    protected static function findDefaultOrderStatusId(string $name, int $seededId): ?int
    {
        $statusId = Status::query()->isForOrder()->where('status_name', $name)->value('status_id')
            ?? Status::query()->isForOrder()->whereKey($seededId)->value('status_id');

        return $statusId ? (int)$statusId : null;
    }

    public function getVisibleBoardColumns(): Collection
    {
        return collect($this->board_columns ?: [])->filter(fn(array $column) => array_get($column, 'isVisible', false))->sortBy('priority');
    }
}
