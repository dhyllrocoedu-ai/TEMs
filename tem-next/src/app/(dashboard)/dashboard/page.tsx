'use client';

import { useSession } from 'next-auth/react';
import {
  Users,
  Car,
  AlertTriangle,
  FileText,
  CreditCard,
  Scale,
  TrendingUp,
  TrendingDown,
  Clock,
  CheckCircle,
  BarChart3,
  MapPin,
} from 'lucide-react';
import { formatCurrency, formatRoleName } from '@/lib/utils';

// Placeholder stats - will be replaced with real API data
const stats = [
  {
    label: 'Total Drivers',
    value: '1,247',
    change: '+12%',
    trend: 'up' as const,
    icon: Users,
    color: 'bg-blue-500',
  },
  {
    label: 'Active Vehicles',
    value: '892',
    change: '+5%',
    trend: 'up' as const,
    icon: Car,
    color: 'bg-green-500',
  },
  {
    label: 'Open Violations',
    value: '356',
    change: '-8%',
    trend: 'down' as const,
    icon: AlertTriangle,
    color: 'bg-red-500',
  },
  {
    label: 'Citations Issued',
    value: '1,089',
    change: '+15%',
    trend: 'up' as const,
    icon: FileText,
    color: 'bg-purple-500',
  },
  {
    label: 'Payments Collected',
    value: formatCurrency(2450000),
    change: '+22%',
    trend: 'up' as const,
    icon: CreditCard,
    color: 'bg-emerald-500',
  },
  {
    label: 'Pending Appeals',
    value: '23',
    change: '-3%',
    trend: 'down' as const,
    icon: Scale,
    color: 'bg-orange-500',
  },
];

const recentViolations = [
  { id: 'VIO-260609-A1B2C3', driver: 'Roberto Garcia', violation: 'Speeding', fine: 1500, status: 'pending', time: '2 hours ago' },
  { id: 'VIO-260608-D4E5F6', driver: 'Ana Lopez', violation: 'Red Light', fine: 2000, status: 'cited', time: '5 hours ago' },
  { id: 'VIO-260608-G7H8I9', driver: 'Jose Santos', violation: 'No Seatbelt', fine: 500, status: 'paid', time: '1 day ago' },
  { id: 'VIO-260607-J1K2L3', driver: 'Maria Reyes', violation: 'Illegal Parking', fine: 500, status: 'appealed', time: '2 days ago' },
  { id: 'VIO-260607-M4N5O6', driver: 'Carlos Cruz', violation: 'No License', fine: 3000, status: 'overdue', time: '3 days ago' },
];

const recentPayments = [
  { id: 'PAY-260609-P1Q2R3', citation: 'CIT-260608-S4T5U6', amount: 1500, method: 'Cash', status: 'completed', time: '1 hour ago' },
  { id: 'PAY-260609-V7W8X9', citation: 'CIT-260607-Y1Z2A3', amount: 2000, method: 'Card', status: 'completed', time: '3 hours ago' },
  { id: 'PAY-260608-B4C5D6', citation: 'CIT-260606-E7F8G9', amount: 500, method: 'Online', status: 'completed', time: '1 day ago' },
];

function getStatusBadge(status: string) {
  const colors: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    cited: 'bg-blue-100 text-blue-800',
    paid: 'bg-green-100 text-green-800',
    appealed: 'bg-purple-100 text-purple-800',
    dismissed: 'bg-gray-100 text-gray-800',
    overdue: 'bg-red-100 text-red-800',
    completed: 'bg-green-100 text-green-800',
  };
  return colors[status] || 'bg-gray-100 text-gray-800';
}

export default function DashboardPage() {
  const { data: session } = useSession();

  return (
    <div className="space-y-6">
      {/* Welcome header */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">
            Welcome back, {session?.user?.name?.split(' ')[0]}! 👋
          </h1>
          <p className="text-gray-500 mt-1">
            {formatRoleName(session?.user?.role || '')} • Here's what's happening today
          </p>
        </div>
        <div className="flex items-center gap-2 text-sm text-gray-500 bg-white px-4 py-2 rounded-lg border border-gray-200">
          <Clock className="w-4 h-4" />
          {new Date().toLocaleDateString('en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
          })}
        </div>
      </div>

      {/* Stats grid */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        {stats.map((stat) => (
          <div
            key={stat.label}
            className="bg-white rounded-xl border border-gray-200 p-5 hover:shadow-lg transition-shadow"
          >
            <div className="flex items-center justify-between mb-3">
              <div className={`w-10 h-10 ${stat.color} rounded-lg flex items-center justify-center`}>
                <stat.icon className="w-5 h-5 text-white" />
              </div>
              <div
                className={`flex items-center gap-1 text-xs font-medium px-2 py-1 rounded-full ${
                  stat.trend === 'up'
                    ? 'bg-green-50 text-green-700'
                    : 'bg-red-50 text-red-700'
                }`}
              >
                {stat.trend === 'up' ? (
                  <TrendingUp className="w-3 h-3" />
                ) : (
                  <TrendingDown className="w-3 h-3" />
                )}
                {stat.change}
              </div>
            </div>
            <p className="text-2xl font-bold text-gray-900">{stat.value}</p>
            <p className="text-sm text-gray-500 mt-1">{stat.label}</p>
          </div>
        ))}
      </div>

      {/* Charts and activity */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Recent Violations */}
        <div className="lg:col-span-2 bg-white rounded-xl border border-gray-200">
          <div className="flex items-center justify-between p-5 border-b border-gray-100">
            <div className="flex items-center gap-2">
              <AlertTriangle className="w-5 h-5 text-red-500" />
              <h2 className="font-semibold text-gray-900">Recent Violations</h2>
            </div>
            <a
              href="/dashboard/violations"
              className="text-sm text-blue-600 hover:text-blue-700 font-medium"
            >
              View All →
            </a>
          </div>
          <div className="divide-y divide-gray-100">
            {recentViolations.map((v) => (
              <div key={v.id} className="px-5 py-4 hover:bg-gray-50 transition-colors">
                <div className="flex items-center justify-between">
                  <div className="flex-1 min-w-0">
                    <p className="text-sm font-medium text-gray-900 truncate">
                      {v.driver}
                    </p>
                    <p className="text-xs text-gray-500 mt-0.5">
                      {v.violation} • {v.id}
                    </p>
                  </div>
                  <div className="flex items-center gap-3 ml-4">
                    <span className="text-sm font-semibold text-gray-900">
                      {formatCurrency(v.fine)}
                    </span>
                    <span
                      className={`text-xs font-medium px-2.5 py-1 rounded-full ${getStatusBadge(v.status)}`}
                    >
                      {v.status.charAt(0).toUpperCase() + v.status.slice(1)}
                    </span>
                  </div>
                </div>
                <p className="text-xs text-gray-400 mt-1">{v.time}</p>
              </div>
            ))}
          </div>
        </div>

        {/* Right sidebar */}
        <div className="space-y-6">
          {/* Quick Actions */}
          <div className="bg-white rounded-xl border border-gray-200 p-5">
            <h2 className="font-semibold text-gray-900 mb-4">Quick Actions</h2>
            <div className="space-y-2">
              <a
                href="/dashboard/violations"
                className="flex items-center gap-3 w-full px-4 py-2.5 bg-red-50 hover:bg-red-100 text-red-700 rounded-lg transition-colors text-sm font-medium"
              >
                <AlertTriangle className="w-4 h-4" />
                Record Violation
              </a>
              <a
                href="/dashboard/citations"
                className="flex items-center gap-3 w-full px-4 py-2.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg transition-colors text-sm font-medium"
              >
                <FileText className="w-4 h-4" />
                Issue Citation
              </a>
              <a
                href="/dashboard/payments"
                className="flex items-center gap-3 w-full px-4 py-2.5 bg-green-50 hover:bg-green-100 text-green-700 rounded-lg transition-colors text-sm font-medium"
              >
                <CreditCard className="w-4 h-4" />
                Process Payment
              </a>
              <a
                href="/dashboard/map"
                className="flex items-center gap-3 w-full px-4 py-2.5 bg-purple-50 hover:bg-purple-100 text-purple-700 rounded-lg transition-colors text-sm font-medium"
              >
                <MapPin className="w-4 h-4" />
                View Map
              </a>
            </div>
          </div>

          {/* Recent Payments */}
          <div className="bg-white rounded-xl border border-gray-200">
            <div className="flex items-center justify-between p-5 border-b border-gray-100">
              <div className="flex items-center gap-2">
                <CreditCard className="w-5 h-5 text-green-500" />
                <h2 className="font-semibold text-gray-900">Recent Payments</h2>
              </div>
              <a
                href="/dashboard/payments"
                className="text-sm text-blue-600 hover:text-blue-700 font-medium"
              >
                View All →
              </a>
            </div>
            <div className="divide-y divide-gray-100">
              {recentPayments.map((p) => (
                <div key={p.id} className="px-5 py-3 hover:bg-gray-50 transition-colors">
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="text-sm font-medium text-gray-900">
                        {formatCurrency(p.amount)}
                      </p>
                      <p className="text-xs text-gray-500">{p.method} • {p.time}</p>
                    </div>
                    <CheckCircle className="w-5 h-5 text-green-500" />
                  </div>
                </div>
              ))}
            </div>
          </div>

          {/* Collection Summary */}
          <div className="bg-gradient-to-br from-blue-600 to-indigo-700 rounded-xl p-5 text-white">
            <div className="flex items-center gap-2 mb-3">
              <BarChart3 className="w-5 h-5" />
              <h2 className="font-semibold">Today's Collection</h2>
            </div>
            <p className="text-3xl font-bold">{formatCurrency(45000)}</p>
            <p className="text-blue-200 text-sm mt-1">18 transactions processed</p>
            <div className="mt-4 pt-4 border-t border-white/20">
              <div className="flex items-center justify-between text-sm">
                <span className="text-blue-200">This Month</span>
                <span className="font-semibold">{formatCurrency(2450000)}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}