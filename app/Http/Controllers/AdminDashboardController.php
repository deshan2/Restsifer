<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Enquiry;
use App\Models\Property;
use App\Models\Report;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AdminDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('view-admin-reports');

        $searchPeriodStart = now()->subDays(30);
        $moderationMetrics = $this->moderationMetrics();

        return response()->json([
            'overview' => [
                'total_users' => User::count(),
                'total_properties' => Property::count(),
                'total_enquiries' => Enquiry::count(),
                'total_reports' => Report::count(),
                'open_support_tickets' => SupportTicket::whereIn(
                    'status',
                    ['open', 'in_progress']
                )->count(),
                'total_searches' => DB::table('property_search_logs')
                    ->where('searched_at', '>=', $searchPeriodStart)
                    ->count(),
                'search_period_days' => 30,
            ],

            'users' => [
                'by_role' => $this->countBy(User::query(), 'role'),
                'by_status' => $this->countBy(User::query(), 'status'),
            ],

            'properties' => [
                'by_status' => $this->countBy(Property::query(), 'status'),
            ],

            'enquiries' => [
                'by_status' => $this->countBy(Enquiry::query(), 'status'),
            ],

            'reports' => [
                'by_status' => $this->countBy(Report::query(), 'status'),
                'by_category' => $this->countBy(Report::query(), 'category'),
            ],

            'support_tickets' => [
                'by_status' => $this->countBy(SupportTicket::query(), 'status'),
                'by_category' => $this->countBy(SupportTicket::query(), 'category'),
            ],

            'search_analytics' => [
                'period_days' => 30,
                'most_searched_cities' => $this->topSearchCities($searchPeriodStart),
                'most_searched_categories' => $this->topSearchCategories($searchPeriodStart),
            ],

            'moderation' => $moderationMetrics,

            'charts' => [
                'monthly_user_registrations' => $this->monthlyCounts(User::query()),
                'monthly_property_listings' => $this->monthlyCounts(Property::query()),
                'monthly_enquiries' => $this->monthlyCounts(Enquiry::query()),
            ],

            'recent_activity' => AuditLog::query()
                ->with('actor:id,name,role')
                ->latest('created_at')
                ->limit(15)
                ->get([
                    'id',
                    'actor_id',
                    'action',
                    'entity_type',
                    'entity_id',
                    'description',
                    'created_at',
                ]),
        ]);
    }

    private function countBy($query, string $column): array
    {
        return $query
            ->select($column)
            ->selectRaw('COUNT(*) as total')
            ->groupBy($column)
            ->orderBy($column)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->{$column} ?? 'unknown',
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function topSearchCities($periodStart): array
    {
        return DB::table('property_search_logs')
            ->join('cities', 'cities.id', '=', 'property_search_logs.city_id')
            ->where('property_search_logs.searched_at', '>=', $periodStart)
            ->select('cities.id', 'cities.city_name')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('cities.id', 'cities.city_name')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->city_name,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function topSearchCategories($periodStart): array
    {
        return DB::table('property_search_logs')
            ->join(
                'property_types',
                'property_types.id',
                '=',
                'property_search_logs.property_type_id'
            )
            ->where('property_search_logs.searched_at', '>=', $periodStart)
            ->select('property_types.id', 'property_types.name')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('property_types.id', 'property_types.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function moderationMetrics(): array
    {
        $events = AuditLog::query()
            ->where('entity_type', 'property')
            ->whereIn('action', [
                'property.submitted',
                'property.resubmitted',
                'property.approved',
                'property.rejected',
            ])
            ->orderBy('entity_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'entity_id', 'action', 'created_at']);

        $durations = [];
        $latestSubmission = [];

        foreach ($events as $event) {
            $propertyId = (int) $event->entity_id;

            if (in_array($event->action, [
                'property.submitted',
                'property.resubmitted',
            ], true)) {
                $latestSubmission[$propertyId] = $event->created_at;
                continue;
            }

            if (!in_array($event->action, [
                'property.approved',
                'property.rejected',
            ], true)) {
                continue;
            }

            if (!isset($latestSubmission[$propertyId])) {
                continue;
            }

            $start = $latestSubmission[$propertyId];
            $end = $event->created_at;

            $elapsedSeconds = $end->getTimestamp() - $start->getTimestamp();

            if ($elapsedSeconds >= 0) {
                $durations[] = $elapsedSeconds / 60;
            }

            unset($latestSubmission[$propertyId]);
        }

        return [
            'average_moderation_minutes' => $durations === []
                ? null
                : round(array_sum($durations) / count($durations), 2),

            'completed_moderation_count' => count($durations),
        ];
    }

    private function monthlyCounts($query): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $end = now()->endOfMonth();

        $driver = DB::connection()->getDriverName();

        $monthExpression = $driver === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        $counts = $query
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw("$monthExpression as month, COUNT(*) as total")
            ->groupByRaw($monthExpression)
            ->pluck('total', 'month');

        $result = [];

        for ($offset = 0; $offset < 12; $offset++) {
            $month = $start->copy()->addMonths($offset);
            $key = $month->format('Y-m');

            $result[] = [
                'month' => $key,
                'total' => (int) ($counts[$key] ?? 0),
            ];
        }

        return $result;
    }
}