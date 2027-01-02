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

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, ['buyer', 'admin'], true);
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class);
    }
}
class Branch extends Model
{
    protected $guarded = ['id'];
}

class Supplier extends Model
{
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    protected static function booted(): void
    {
        static::addGlobalScope('branch', function ($query) {
            if (auth()->user()?->role !== 'admin') {
                $query->where('suppliers.branch_id', auth()->user()?->branch_id);
            }
        });
    }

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
    protected static function booted(): void
    {
        static::addGlobalScope('branch', fn ($query) => $query->whereHas('supplier'));
    }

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
        static::addGlobalScope('branch', fn ($query) => $query->whereHas('product'));
        static::saving(function (Receipt $receipt) {
            abort_unless(Product::whereKey($receipt->product_id)->exists(), 403);
        });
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
        return $user->role === 'admin';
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
class ReceivingPolicy extends CatalogPolicy
{
    public function create(User $user): bool
    {
        return $user->role === 'admin' || filled($user->branch_id);
    }

    public function update(User $user, Model $item): bool
    {
        return Receipt::whereKey($item)->exists();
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
class VisibleUnits extends StatsOverviewWidget
{
    use InteractsWithPageTable;

    protected function getTablePage(): string
    {
        return ReceiptIndex::class;
    }

    protected function getStats(): array
    {
        return [Stat::make('Filtered units', $this->getPageTableQuery()->sum('qty'))];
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
        return $schema->components([TextInput::make('name')->required(), TextInput::make('email')->email()->required()->unique(ignoreRecord: true), Select::make('branch_id')->relationship('branch', 'name')->required(), Select::make('role')->options(['admin' => 'Administrator', 'buyer' => 'Branch operator'])->required(), TextInput::make('password')->password()->minLength(12)->maxLength(72)->required(fn (string $operation) => $operation === 'create')->dehydrated(fn ($state) => filled($state))->afterStateHydrated(fn ($component) => $component->state(null))]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->sortable()->searchable(),
            TextColumn::make('email')->sortable()->searchable(),
            TextColumn::make('branch.name'), TextColumn::make('role')->sortable()->searchable(),
            TextColumn::make('created_at')->sortable()->searchable(),
            TextColumn::make('updated_at')->sortable()->searchable()])->filters([SelectFilter::make('role')->options(['admin' => 'Admin', 'buyer' => 'Branch operator'])])->recordActions([EditAction::make()]);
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
        return $schema->components([TextInput::make('name')->required()->unique(ignoreRecord: true), Select::make('branch_id')->relationship('branch', 'name')->required()->disabledOn('edit'), TextInput::make('city')->required(), TextInput::make('contact')->required(), Toggle::make('active')->default(true)]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->sortable()->searchable(),
            TextColumn::make('branch.name'), TextColumn::make('city')->sortable()->searchable(),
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

class BranchResource extends Resource
{
    protected static ?string $model = Branch::class;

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
            TextColumn::make('updated_at')->sortable()->searchable()])->filters([SelectFilter::make('code')->options(fn () => Branch::pluck('code', 'code')->all())])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => BranchIndex::route('/')];
    }
}
class BranchIndex extends ManageRecords
{
    protected static string $resource = BranchResource::class;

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
        return $schema->components([TextInput::make('sku')->required()->unique(ignoreRecord: true), TextInput::make('name')->required(), Select::make('supplier_id')->relationship('supplier', 'name')->required()->disabledOn('edit'), Select::make('category_id')->relationship('category', 'name')->required(), TextInput::make('cost')->label('Cost in centavos')->integer()->minValue(0)->required()]);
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
        return $schema->components([TextInput::make('number')->required()->unique(ignoreRecord: true), Select::make('product_id')->relationship('product', 'sku')->required()->disabledOn('edit'), TextInput::make('qty')->integer()->minValue(1)->required(), DatePicker::make('received_on')->required()]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('number')->sortable()->searchable(),
            TextColumn::make('product.supplier.branch.name')->label('Branch'), TextColumn::make('product.sku')->sortable()->searchable(),
            TextColumn::make('qty')->sortable()->searchable(),
            TextColumn::make('user.name')->sortable()->searchable(),
            TextColumn::make('received_on')->sortable()->searchable()])->filters([SelectFilter::make('product')->relationship('product', 'sku'),
                SelectFilter::make('branch')->options(fn () => Branch::pluck('name', 'id')->all())->visible(fn () => auth()->user()->role === 'admin')
                    ->query(fn ($query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->whereHas('product.supplier', fn ($s) => $s->where('branch_id', $id)))),
                SelectFilter::make('received_on')->label('Business date')->options(fn () => Receipt::orderBy('received_on')->distinct()->pluck('received_on', 'received_on')->all())])->recordActions([EditAction::make()]);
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
        return [VisibleUnits::class, ReceiptChart::class];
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
        Gate::policy(Branch::class, AccountsPolicy::class);
        Gate::policy(Receipt::class, ReceivingPolicy::class);
        foreach ([Supplier::class, Category::class, Product::class] as $class) {
            Gate::policy($class, CatalogPolicy::class);
        }
    }

    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('desk')->path('desk')->login()
            ->resources([BranchResource::class, UserResource::class, CategoryResource::class, SupplierResource::class, ProductResource::class, ReceiptResource::class])
            ->pages([Dashboard::class])->widgets([Units::class])
            ->middleware(['web', AuthenticateSession::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class]);
    }
}
