<?php

namespace Campus;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\ManageRecords;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class User extends \Illuminate\Foundation\Auth\User implements FilamentUser
{
    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, ['buyer', 'admin', 'auditor'], true);
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class);
    }
}
class Supplier extends Model
{
    protected $guarded = ['id'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
class Category extends Model
{
    protected $guarded = ['id'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
class Product extends Model
{
    protected $guarded = ['id'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class);
    }
}
class Receipt extends Model
{
    protected $guarded = ['id', 'user_id'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Receipt $r) {
            $r->user_id = auth()->id();
        });
    }
}

class CatalogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $item): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'buyer'], true);
    }

    public function update(User $user, Model $item): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Model $item): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
class AccountsPolicy extends CatalogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }
}
class ReceiptList extends RelationManager
{
    protected static string $relationship = 'receipts';

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('number'), TextColumn::make('qty'), TextColumn::make('received_on')]);
    }
}
class ProductEdit extends EditRecord
{
    protected static string $resource = ProductResource::class;
}
class Units extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [Stat::make('Received units', Receipt::sum('qty')),
            Stat::make('Products', Product::count())];
    }
}
class ReceiptChart extends ChartWidget
{
    use InteractsWithPageTable;

    protected ?string $heading = 'Received units by day';

    protected function getTablePage(): string
    {
        return ReceiptIndex::class;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $days = $this->getPageTableQuery()->reorder()->selectRaw('received_on, sum(qty) as total')->groupBy('received_on')->orderBy('received_on')->pluck('total', 'received_on');

        return ['datasets' => [['label' => 'Units', 'data' => $days->values()->all()]], 'labels' => $days->keys()->all()];
    }
}

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->required(), TextInput::make('email')->email()->required()->unique(ignoreRecord: true), Select::make('role')->options(['admin' => 'Administrator', 'buyer' => 'Buyer', 'auditor' => 'Auditor'])->required(), TextInput::make('password')->password()->minLength(12)->maxLength(72)->required(fn (string $operation) => $operation === 'create')->dehydrated(fn ($state) => filled($state))->afterStateHydrated(fn ($component) => $component->state(null))]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->sortable()->searchable(),
            TextColumn::make('email')->sortable()->searchable(),
            TextColumn::make('role')->sortable()->searchable(),
            TextColumn::make('created_at')->sortable()->searchable(),
            TextColumn::make('updated_at')->sortable()->searchable()])->filters([SelectFilter::make('role')->options(['admin' => 'Admin', 'buyer' => 'Buyer', 'auditor' => 'Auditor'])])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => UserIndex::route('/')];
    }
}
class UserIndex extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->required()->unique(ignoreRecord: true), TextInput::make('city')->required(), TextInput::make('contact')->required(), Toggle::make('active')->default(true)]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->sortable()->searchable(),
            TextColumn::make('city')->sortable()->searchable(),
            TextColumn::make('contact')->sortable()->searchable(),
            TextColumn::make('active')->sortable()->searchable(),
            TextColumn::make('created_at')->sortable()->searchable()])->filters([TernaryFilter::make('active')])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => SupplierIndex::route('/')];
    }
}
class SupplierIndex extends ManageRecords
{
    protected static string $resource = SupplierResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->required()->unique(ignoreRecord: true), TextInput::make('code')->required()->unique(ignoreRecord: true), Textarea::make('notes')->maxLength(500)]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->sortable()->searchable(),
            TextColumn::make('code')->sortable()->searchable(),
            TextColumn::make('notes')->sortable()->searchable(),
            TextColumn::make('created_at')->sortable()->searchable(),
            TextColumn::make('updated_at')->sortable()->searchable()])->filters([SelectFilter::make('code')->options(fn () => Category::pluck('code', 'code')->all())])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => CategoryIndex::route('/')];
    }
}
class CategoryIndex extends ManageRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('sku')->required()->unique(ignoreRecord: true), TextInput::make('name')->required(), Select::make('supplier_id')->relationship('supplier', 'name')->required(), Select::make('category_id')->relationship('category', 'name')->required(), TextInput::make('cost')->label('Cost in centavos')->integer()->minValue(0)->required()]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('sku')->sortable()->searchable(),
            TextColumn::make('name')->sortable()->searchable(),
            TextColumn::make('supplier.name')->sortable()->searchable(),
            TextColumn::make('category.name')->sortable()->searchable(),
            TextColumn::make('cost')->sortable()->searchable()])->filters([SelectFilter::make('supplier')->relationship('supplier', 'name')])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ProductIndex::route('/'), 'edit' => ProductEdit::route('/{record}/edit')];
    }

    public static function getRelations(): array
    {
        return [ReceiptList::class];
    }
}
class ProductIndex extends ManageRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

class ReceiptResource extends Resource
{
    protected static ?string $model = Receipt::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('number')->required()->unique(ignoreRecord: true), Select::make('product_id')->relationship('product', 'sku')->required(), TextInput::make('qty')->integer()->minValue(1)->required(), DatePicker::make('received_on')->required()]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('number')->sortable()->searchable(),
            TextColumn::make('product.sku')->sortable()->searchable(),
            TextColumn::make('qty')->sortable()->searchable(),
            TextColumn::make('user.name')->sortable()->searchable(),
            TextColumn::make('received_on')->sortable()->searchable()])->filters([SelectFilter::make('product')->relationship('product', 'sku')])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ReceiptIndex::route('/')];
    }
}
class ReceiptIndex extends ManageRecords
{
    protected static string $resource = ReceiptResource::class;

    use ExposesTableToWidgets;

    protected function getHeaderWidgets(): array
    {
        return [ReceiptChart::class];
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make(), Action::make('export')->label('Export all receipts')->url('/receipts.csv')->visible(fn () => auth()->user()->role !== 'buyer')];
    }
}

class Desk extends PanelProvider
{
    public function boot(): void
    {
        Gate::policy(User::class, AccountsPolicy::class);
        foreach ([Supplier::class, Category::class, Product::class, Receipt::class] as $class) {
            Gate::policy($class, CatalogPolicy::class);
        }
    }

    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('desk')->path('desk')->login()
            ->resources([UserResource::class, CategoryResource::class, SupplierResource::class, ProductResource::class, ReceiptResource::class])
            ->pages([Dashboard::class])->widgets([Units::class])
            ->middleware(['web', AuthenticateSession::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class]);
    }
}
