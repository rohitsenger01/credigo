'use client';

import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import Link from 'next/link';
import { useAuthStore } from '@/stores/authStore';
import { wallet, loans, kyc } from '@/lib/api';
import { formatCurrency, formatCreditScore, getCreditScoreColor } from '@/lib/utils';
import {
  Wallet as WalletIcon,
  CreditCard,
  FileText,
  User,
  LogOut,
  ChevronRight,
  AlertCircle,
  CheckCircle,
  Clock,
} from 'lucide-react';

export default function Dashboard() {
  const router = useRouter();
  const { user, isAuthenticated, logout } = useAuthStore();
  const [walletData, setWalletData] = useState<any>(null);
  const [loansData, setLoansData] = useState<any[]>([]);
  const [kycStatus, setKycStatus] = useState<any>(null);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    if (!isAuthenticated) {
      router.push('/login');
      return;
    }

    fetchDashboardData();
  }, [isAuthenticated, router]);

  const fetchDashboardData = async () => {
    try {
      const [walletRes, loansRes, kycRes] = await Promise.all([
        wallet.getBalance(),
        loans.getAll(),
        kyc.status(),
      ]);
      setWalletData(walletRes.data.data);
      setLoansData(loansRes.data.data);
      setKycStatus(kycRes.data.data);
    } catch (error: any) {
      console.error('Dashboard Error:', error);
      console.error('Error Response:', error.response);
      console.error('Error Message:', error.message);
      if (error.response?.status === 401) {
        logout();
        router.push('/login');
      }
    } finally {
      setIsLoading(false);
    }
  };

  const handleLogout = () => {
    logout();
    router.push('/');
  };

  if (!isAuthenticated || isLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
      </div>
    );
  }

  const activeLoans = loansData.filter(
    (loan) => loan.status === 'disbursed' || loan.status === 'approved'
  );

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Navigation */}
      <nav className="bg-white shadow-sm">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex justify-between h-16 items-center">
            <Link href="/" className="flex items-center">
              <WalletIcon className="h-8 w-8 text-blue-600 mr-2" />
              <span className="text-2xl font-bold text-gray-900">Credigo</span>
            </Link>
            <div className="flex items-center space-x-4">
              <span className="text-gray-700">{user?.name}</span>
              <button onClick={handleLogout} className="text-gray-600 hover:text-red-600">
                <LogOut className="h-5 w-5" />
              </button>
            </div>
          </div>
        </div>
      </nav>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {/* Welcome Section */}
        <div className="mb-8">
          <h1 className="text-3xl font-bold text-gray-900">Welcome back, {user?.name}!</h1>
          <p className="text-gray-600">Here&apos;s your financial overview</p>
        </div>

        {/* Credit Score Card */}
        <div className="card mb-8 bg-gradient-to-r from-blue-600 to-blue-800 text-white">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-blue-100 mb-1">Your Credit Score</p>
              <p className={`text-4xl font-bold ${getCreditScoreColor(user?.credit_score || 300).replace('text-', 'text-white')}`}>
                {user?.credit_score}
              </p>
              <p className="text-blue-100 mt-1">
                {formatCreditScore(user?.credit_score || 300)}
              </p>
            </div>
            <div className="text-right">
              <p className="text-blue-100 mb-1">Max Loan Amount</p>
              <p className="text-2xl font-bold">
                {user?.credit_score && user.credit_score >= 800
                  ? '₹50,000'
                  : user?.credit_score && user.credit_score >= 700
                  ? '₹40,000'
                  : user?.credit_score && user.credit_score >= 600
                  ? '₹30,000'
                  : user?.credit_score && user.credit_score >= 500
                  ? '₹20,000'
                  : '₹500-5,000'}
              </p>
            </div>
          </div>
        </div>

        {/* Quick Stats */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
          <div className="card">
            <div className="flex items-center justify-between mb-4">
              <WalletIcon className="h-8 w-8 text-blue-600" />
              <span className="text-sm text-gray-500">Balance</span>
            </div>
            <p className="text-2xl font-bold text-gray-900">
              {formatCurrency(walletData?.balance || 0)}
            </p>
            <Link
              href="/wallet"
              className="text-blue-600 text-sm hover:underline mt-2 inline-block"
            >
              View Wallet
            </Link>
          </div>

          <div className="card">
            <div className="flex items-center justify-between mb-4">
              <CreditCard className="h-8 w-8 text-green-600" />
              <span className="text-sm text-gray-500">Active Loans</span>
            </div>
            <p className="text-2xl font-bold text-gray-900">{activeLoans.length}</p>
            <Link
              href="/loans"
              className="text-blue-600 text-sm hover:underline mt-2 inline-block"
            >
              View Loans
            </Link>
          </div>

          <div className="card">
            <div className="flex items-center justify-between mb-4">
              <FileText className="h-8 w-8 text-orange-600" />
              <span className="text-sm text-gray-500">KYC Status</span>
            </div>
            <div className="flex items-center">
              {kycStatus?.status === 'approved' ? (
                <>
                  <CheckCircle className="h-5 w-5 text-green-600 mr-2" />
                  <span className="font-semibold text-green-600">Verified</span>
                </>
              ) : kycStatus?.status === 'pending' ? (
                <>
                  <Clock className="h-5 w-5 text-yellow-600 mr-2" />
                  <span className="font-semibold text-yellow-600">Pending</span>
                </>
              ) : (
                <>
                  <AlertCircle className="h-5 w-5 text-red-600 mr-2" />
                  <span className="font-semibold text-red-600">Not Submitted</span>
                </>
              )}
            </div>
            {kycStatus?.status !== 'approved' && (
              <Link
                href="/kyc"
                className="text-blue-600 text-sm hover:underline mt-2 inline-block"
              >
                Complete KYC
              </Link>
            )}
          </div>
        </div>

        {/* Quick Actions */}
        <div className="card">
          <h2 className="text-xl font-bold text-gray-900 mb-6">Quick Actions</h2>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <Link
              href="/loans/apply"
              className="flex items-center p-4 border rounded-lg hover:bg-blue-50 transition-colors"
            >
              <div className="bg-blue-100 p-3 rounded-lg mr-4">
                <CreditCard className="h-6 w-6 text-blue-600" />
              </div>
              <div>
                <p className="font-semibold text-gray-900">Apply for Loan</p>
                <p className="text-sm text-gray-500">Get instant approval</p>
              </div>
              <ChevronRight className="h-5 w-5 text-gray-400 ml-auto" />
            </Link>

            <Link
              href="/emi-calculator"
              className="flex items-center p-4 border rounded-lg hover:bg-blue-50 transition-colors"
            >
              <div className="bg-green-100 p-3 rounded-lg mr-4">
                <WalletIcon className="h-6 w-6 text-green-600" />
              </div>
              <div>
                <p className="font-semibold text-gray-900">EMI Calculator</p>
                <p className="text-sm text-gray-500">Calculate your EMIs</p>
              </div>
              <ChevronRight className="h-5 w-5 text-gray-400 ml-auto" />
            </Link>

            <Link
              href="/wallet"
              className="flex items-center p-4 border rounded-lg hover:bg-blue-50 transition-colors"
            >
              <div className="bg-purple-100 p-3 rounded-lg mr-4">
                <User className="h-6 w-6 text-purple-600" />
              </div>
              <div>
                <p className="font-semibold text-gray-900">Pay EMI</p>
                <p className="text-sm text-gray-500">Repay your loan</p>
              </div>
              <ChevronRight className="h-5 w-5 text-gray-400 ml-auto" />
            </Link>

            <Link
              href="/chat"
              className="flex items-center p-4 border rounded-lg hover:bg-blue-50 transition-colors"
            >
              <div className="bg-orange-100 p-3 rounded-lg mr-4">
                <AlertCircle className="h-6 w-6 text-orange-600" />
              </div>
              <div>
                <p className="font-semibold text-gray-900">Support</p>
                <p className="text-sm text-gray-500">Chat with us</p>
              </div>
              <ChevronRight className="h-5 w-5 text-gray-400 ml-auto" />
            </Link>
          </div>
        </div>
      </div>
    </div>
  );
}
