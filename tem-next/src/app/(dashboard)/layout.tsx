'use client';

import { useState, useEffect } from 'react';
import { useSession, signOut } from 'next-auth/react';
import { usePathname } from 'next/navigation';
import Link from 'next/link';
import {
  Shield,
  LayoutDashboard,
  Users,
  Car,
  AlertTriangle,
  FileText,
  CreditCard,
  Scale,
  Building,
  Map,
  UserCog,
  ShieldCheck,
  ScrollText,
  BarChart3,
  Bell,
  LogOut,
  Menu,
  X,
  ChevronDown,
  User,
} from 'lucide-react';
import { formatRoleName, getInitials } from '@/lib/utils';
import { Permission, ROLE_PERMISSIONS } from '@/types';

const navItems: { label: string; href: string; icon: string; permission?: Permission }[] = [
  { label: 'Dashboard', href: '/dashboard', icon: 'LayoutDashboard', permission: 'dashboard' as Permission },
  { label: 'Drivers', href: '/dashboard/drivers', icon: 'Users', permission: 'drivers' as Permission },
  { label: 'Vehicles', href: '/dashboard/vehicles', icon: 'Car', permission: 'vehicles' as Permission },
  { label: 'Violations', href: '/dashboard/violations', icon: 'AlertTriangle', permission: 'violations' as Permission },
  { label: 'Citations', href: '/dashboard/citations', icon: 'FileText', permission: 'citations' as Permission },
  { label: 'Payments', href: '/dashboard/payments', icon: 'CreditCard', permission: 'payments' as Permission },
  { label: 'Appeals', href: '/dashboard/appeals', icon: 'Scale', permission: 'appeals' as Permission },
  { label: 'Front Desk', href: '/dashboard/front-desk', icon: 'Building', permission: 'front_desk' as Permission },
  { label: 'Map / GPS', href: '/dashboard/map', icon: 'Map', permission: 'map' as Permission },
  { label: 'Users', href: '/dashboard/users', icon: 'UserCog', permission: 'users' as Permission },
  { label: 'Roles', href: '/dashboard/roles', icon: 'ShieldCheck', permission: 'roles' as Permission },
  { label: 'Audit Logs', href: '/dashboard/audit', icon: 'ScrollText', permission: 'audit' as Permission },
  { label: 'Reports', href: '/dashboard/reports', icon: 'BarChart3', permission: 'reports' as Permission },
  { label: 'Notifications', href: '/dashboard/notifications', icon: 'Bell', permission: 'notifications' as Permission },
];

const iconMap: Record<string, React.ElementType> = {
  LayoutDashboard,
  Users,
  Car,
  AlertTriangle,
  FileText,
  CreditCard,
  Scale,
  Building,
  Map,
  UserCog,
  ShieldCheck,
  ScrollText,
  BarChart3,
  Bell,
};

export default function DashboardLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  const { data: session } = useSession();
  const pathname = usePathname();
  const [sidebarOpen, setSidebarOpen] = useState(true);
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [userMenuOpen, setUserMenuOpen] = useState(false);

  const userRole = (session?.user?.role || '') as keyof typeof ROLE_PERMISSIONS;
  const userPermissions = ROLE_PERMISSIONS[userRole] || [];

  const filteredNavItems = navItems.filter(item =>
    !item.permission || userPermissions.includes(item.permission)
  );

  // Close mobile menu on route change
  useEffect(() => {
    setMobileMenuOpen(false);
  }, [pathname]);

  // Close user menu when clicking outside
  useEffect(() => {
    const handleClick = () => setUserMenuOpen(false);
    if (userMenuOpen) {
      document.addEventListener('click', handleClick);
      return () => document.removeEventListener('click', handleClick);
    }
  }, [userMenuOpen]);

  const SidebarContent = () => (
    <div className="flex flex-col h-full">
      {/* Logo */}
      <div className="flex items-center gap-3 px-6 py-5 border-b border-blue-800/50">
        <div className="flex items-center justify-center w-10 h-10 bg-white/10 rounded-xl">
          <Shield className="w-6 h-6 text-white" />
        </div>
        <div className="flex-1 min-w-0">
          <h1 className="text-white font-bold text-sm tracking-wide truncate">
            TEM SYSTEM
          </h1>
          <p className="text-blue-300 text-xs truncate">Enforcement Management</p>
        </div>
      </div>

      {/* Navigation */}
      <nav className="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        {filteredNavItems.map((item) => {
          const Icon = iconMap[item.icon] || LayoutDashboard;
          const isActive = pathname === item.href;
          return (
            <Link
              key={item.href}
              href={item.href}
              className={`flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all ${
                isActive
                  ? 'bg-white/15 text-white shadow-lg shadow-blue-900/20'
                  : 'text-blue-200 hover:bg-white/10 hover:text-white'
              }`}
            >
              <Icon className="w-5 h-5 flex-shrink-0" />
              <span className="truncate">{item.label}</span>
            </Link>
          );
        })}
      </nav>

      {/* User section */}
      <div className="border-t border-blue-800/50 px-3 py-4">
        <div className="flex items-center gap-3 px-3 py-2">
          <div className="w-9 h-9 bg-blue-500 rounded-full flex items-center justify-center text-white text-sm font-bold flex-shrink-0">
            {getInitials(session?.user?.name || 'U')}
          </div>
          <div className="flex-1 min-w-0">
            <p className="text-white text-sm font-medium truncate">
              {session?.user?.name}
            </p>
            <p className="text-blue-300 text-xs truncate">
              {formatRoleName(session?.user?.role || '')}
            </p>
          </div>
        </div>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Mobile menu overlay */}
      {mobileMenuOpen && (
        <div
          className="fixed inset-0 bg-black/50 z-40 lg:hidden"
          onClick={() => setMobileMenuOpen(false)}
        />
      )}

      {/* Sidebar - Desktop */}
      <aside
        className={`fixed top-0 left-0 z-30 h-screen bg-gradient-to-b from-blue-900 to-blue-950 transition-all duration-300 hidden lg:flex flex-col ${
          sidebarOpen ? 'w-64' : 'w-20'
        }`}
      >
        <SidebarContent />
        {/* Toggle button */}
        <button
          onClick={() => setSidebarOpen(!sidebarOpen)}
          className="absolute -right-3 top-20 w-6 h-6 bg-white rounded-full shadow-lg flex items-center justify-center text-gray-600 hover:text-gray-900 transition-colors"
        >
          {sidebarOpen ? <X className="w-3 h-3" /> : <Menu className="w-3 h-3" />}
        </button>
      </aside>

      {/* Sidebar - Mobile */}
      <aside
        className={`fixed top-0 left-0 z-50 h-screen w-64 bg-gradient-to-b from-blue-900 to-blue-950 transition-transform duration-300 lg:hidden ${
          mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'
        }`}
      >
        <SidebarContent />
        <button
          onClick={() => setMobileMenuOpen(false)}
          className="absolute top-4 right-4 text-blue-300 hover:text-white"
        >
          <X className="w-6 h-6" />
        </button>
      </aside>

      {/* Main content */}
      <div
        className={`transition-all duration-300 ${
          sidebarOpen ? 'lg:ml-64' : 'lg:ml-20'
        }`}
      >
        {/* Top bar */}
        <header className="sticky top-0 z-20 bg-white border-b border-gray-200 shadow-sm">
          <div className="flex items-center justify-between px-4 lg:px-6 py-3">
            <div className="flex items-center gap-3">
              <button
                onClick={() => setMobileMenuOpen(true)}
                className="lg:hidden p-2 rounded-lg hover:bg-gray-100 text-gray-600"
              >
                <Menu className="w-5 h-5" />
              </button>
              <h2 className="text-lg font-semibold text-gray-800">
                {navItems.find(n => n.href === pathname)?.label || 'Dashboard'}
              </h2>
            </div>

            <div className="flex items-center gap-3">
              {/* User menu */}
              <div className="relative">
                <button
                  onClick={(e) => {
                    e.stopPropagation();
                    setUserMenuOpen(!userMenuOpen);
                  }}
                  className="flex items-center gap-2 p-2 rounded-lg hover:bg-gray-100 transition-colors"
                >
                  <div className="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center text-white text-sm font-bold">
                    {getInitials(session?.user?.name || 'U')}
                  </div>
                  <span className="hidden md:block text-sm font-medium text-gray-700">
                    {session?.user?.name}
                  </span>
                  <ChevronDown className="w-4 h-4 text-gray-500" />
                </button>

                {userMenuOpen && (
                  <div className="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl border border-gray-200 py-2 z-50">
                    <div className="px-4 py-3 border-b border-gray-100">
                      <p className="text-sm font-semibold text-gray-800">
                        {session?.user?.name}
                      </p>
                      <p className="text-xs text-gray-500">{session?.user?.email}</p>
                      <p className="text-xs text-blue-600 mt-1">
                        {formatRoleName(session?.user?.role || '')}
                      </p>
                    </div>
                    <button
                      onClick={() => signOut({ callbackUrl: '/login' })}
                      className="flex items-center gap-2 w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors"
                    >
                      <LogOut className="w-4 h-4" />
                      Sign Out
                    </button>
                  </div>
                )}
              </div>
            </div>
          </div>
        </header>

        {/* Page content */}
        <main className="p-4 lg:p-6">
          {children}
        </main>
      </div>
    </div>
  );
}