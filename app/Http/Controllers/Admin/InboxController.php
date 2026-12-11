<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\UpdatesInboxStatus;
use App\Http\Controllers\Controller;
use App\Support\AdminInbox;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Read-only inbox for submissions from the public site: list, view, change status / notes, delete.
 */
abstract class InboxController extends Controller
{
    use UpdatesInboxStatus;

    /** Key in AdminInbox::sources(). */
    protected string $key;

    /** @var array<int, string> */
    protected array $searchColumns = [];

    public function index(Request $request): View
    {
        AdminInbox::rememberListUrl($this->key);
        $model = $this->source()['model'];
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();
        $status = array_key_exists($status, $model::statuses()) ? $status : '';

        $items = $model::query()
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                foreach ($this->searchColumns as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }
            }))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.inbox.index', [
            'key' => $this->key,
            'source' => $this->source(),
            'items' => $items,
            'search' => $search,
            'status' => $status,
            'statuses' => $model::statuses(),
            'statusCounts' => $this->statusCounts(),
        ]);
    }

    public function show(string $id): View
    {
        return view('admin.inbox.show', [
            'key' => $this->key,
            'source' => $this->source(),
            'item' => $this->find($id),
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $this->applyInboxUpdate($request, $this->find($id));

        return back()->with('status', $this->source()['singular'].' updated.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $this->find($id)->delete();

        return redirect()->route($this->source()['route'].'.index')
            ->with('status', $this->source()['singular'].' deleted.');
    }

    protected function source(): array
    {
        return AdminInbox::source($this->key);
    }

    protected function find(string $id): Model
    {
        return $this->source()['model']::findOrFail($id);
    }

    /** @return array<string, int> */
    protected function statusCounts(): array
    {
        return $this->source()['model']::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}
