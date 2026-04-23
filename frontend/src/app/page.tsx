'use client';

import Link from 'next/link';
import { useEffect } from 'react';
import { useRouter } from 'next/navigation';
import { useAuthStore } from '@/stores/authStore';
import { Wallet, Shield, Zap, Clock, ChevronRight, CheckCircle } from 'lucide-react';

export default function Home() {
  const router = useRouter();
  const { isAuthenticated } = useAuthStore();

  useEffect(() => {
    if (isAuthenticated) {
      router.push('/dashboard');
    }
  }, [isAuthenticated, router]);

  const features = [
    {
      icon: Zap,
      title: 'Instant Approval',
      description: 'AI-powered loan approval in minutes',
    },
    {
      icon: Wallet,
      title: '₹500 - ₹50,000',
      description: 'Flexible loan amounts for your needs',
    },
    {
      icon: Shield,
      title: 'Secure & Trusted',
      description: 'Bank-grade security for your data',
    },
    {
      icon: Clock,
      title: '24/7 Access',
      description: 'Apply anytime, anywhere',
    },
  ];

  return (
    <div className="min-h-screen bg-gradient-to-b from-blue-50 to-white">
      {/* Navigation */}
      <nav className="bg-white shadow-sm">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex justify-between h-16 items-center">
            <div className="flex items-center">
              <Wallet className="h-8 w-8 text-blue-600 mr-2" />
              <span className="text-2xl font-bold text-gray-900">Credigo</span>
            </div>
            <div className="flex items-center space-x-4">
              <Link href="/login" className="text-gray-600 hover:text-gray-900">
                Login
              </Link>
              <Link href="/register" className="btn-primary">
                Get Started
              </Link>
            </div>
          </div>
        </div>
      </nav>

      {/* Hero Section */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
        <div className="text-center">
          <h1 className="text-5xl font-bold text-gray-900 mb-6">
            Instant Loans with
            <span className="text-blue-600"> AI-Powered</span> Approval
          </h1>
          <p className="text-xl text-gray-600 mb-8 max-w-2xl mx-auto">
            Get loans from ₹500 to ₹50,000 in minutes. No paperwork, no waiting.
            Just download the app and apply!
          </p>
          <div className="flex justify-center space-x-4">
            <Link href="/register" className="btn-primary text-lg px-8 py-4">
              Apply Now
              <ChevronRight className="inline-block ml-2 h-5 w-5" />
            </Link>
            <Link href="/login" className="px-8 py-4 border-2 border-blue-600 text-blue-600 rounded-lg font-medium hover:bg-blue-50 transition-colors">
              I have an account
            </Link>
          </div>
        </div>
      </div>

      {/* Features Section */}
      <div className="bg-white py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center mb-12">
            <h2 className="text-3xl font-bold text-gray-900">Why Choose Credigo?</h2>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            {features.map((feature, index) => (
              <div key={index} className="card text-center">
                <div className="inline-flex items-center justify-center w-12 h-12 bg-blue-100 rounded-lg mb-4">
                  <feature.icon className="h-6 w-6 text-blue-600" />
                </div>
                <h3 className="text-lg font-semibold text-gray-900 mb-2">{feature.title}</h3>
                <p className="text-gray-600">{feature.description}</p>
              </div>
            ))}
          </div>
        </div>
      </div>

      {/* How It Works */}
      <div className="py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center mb-12">
            <h2 className="text-3xl font-bold text-gray-900">How It Works</h2>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div className="text-center">
              <div className="inline-flex items-center justify-center w-16 h-16 bg-blue-600 text-white rounded-full text-2xl font-bold mb-4">
                1
              </div>
              <h3 className="text-xl font-semibold text-gray-900 mb-2">Complete KYC</h3>
              <p className="text-gray-600">Upload your Aadhaar and PAN card</p>
            </div>
            <div className="text-center">
              <div className="inline-flex items-center justify-center w-16 h-16 bg-blue-600 text-white rounded-full text-2xl font-bold mb-4">
                2
              </div>
              <h3 className="text-xl font-semibold text-gray-900 mb-2">Apply for Loan</h3>
              <p className="text-gray-600">Choose amount and tenure</p>
            </div>
            <div className="text-center">
              <div className="inline-flex items-center justify-center w-16 h-16 bg-blue-600 text-white rounded-full text-2xl font-bold mb-4">
                3
              </div>
              <h3 className="text-xl font-semibold text-gray-900 mb-2">Get Money</h3>
              <p className="text-gray-600">Instant approval and disbursement</p>
            </div>
          </div>
        </div>
      </div>

      {/* Eligibility Section */}
      <div className="bg-blue-600 py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <div>
              <h2 className="text-3xl font-bold text-white mb-6">
                Simple Eligibility Criteria
              </h2>
              <ul className="space-y-4">
                <li className="flex items-center text-white">
                  <CheckCircle className="h-6 w-6 mr-3" />
                  Indian citizen aged 18+
                </li>
                <li className="flex items-center text-white">
                  <CheckCircle className="h-6 w-6 mr-3" />
                  Valid Aadhaar and PAN card
                </li>
                <li className="flex items-center text-white">
                  <CheckCircle className="h-6 w-6 mr-3" />
                  Bank account for disbursement
                </li>
                <li className="flex items-center text-white">
                  <CheckCircle className="h-6 w-6 mr-3" />
                  Minimum credit score of 300
                </li>
              </ul>
            </div>
            <div className="bg-white rounded-2xl p-8">
              <h3 className="text-2xl font-bold text-gray-900 mb-4">Loan Amounts</h3>
              <div className="space-y-3">
                <div className="flex justify-between items-center py-2 border-b">
                  <span className="text-gray-600">Credit Score 800+</span>
                  <span className="font-semibold">₹50,000</span>
                </div>
                <div className="flex justify-between items-center py-2 border-b">
                  <span className="text-gray-600">Credit Score 700-799</span>
                  <span className="font-semibold">₹40,000</span>
                </div>
                <div className="flex justify-between items-center py-2 border-b">
                  <span className="text-gray-600">Credit Score 600-699</span>
                  <span className="font-semibold">₹30,000</span>
                </div>
                <div className="flex justify-between items-center py-2 border-b">
                  <span className="text-gray-600">Credit Score 500-599</span>
                  <span className="font-semibold">₹20,000</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Footer */}
      <footer className="bg-gray-900 text-white py-12">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex justify-between items-center">
            <div className="flex items-center">
              <Wallet className="h-8 w-8 text-blue-400 mr-2" />
              <span className="text-2xl font-bold">Credigo</span>
            </div>
            <p className="text-gray-400">
              © 2024 Credigo. All rights reserved.
            </p>
          </div>
        </div>
      </footer>
    </div>
  );
}
