import { type ClassValue, clsx } from "clsx"
import { twMerge } from "tailwind-merge"

export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs))
}

export function formatCurrency(amount: number): string {
  return new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: 'INR',
    maximumFractionDigits: 0,
  }).format(amount);
}

export function formatDate(date: string | Date): string {
  return new Intl.DateTimeFormat('en-IN', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  }).format(new Date(date));
}

export function formatCreditScore(score: number): string {
  if (score >= 800) return 'Excellent';
  if (score >= 700) return 'Good';
  if (score >= 600) return 'Fair';
  if (score >= 500) return 'Poor';
  return 'Very Poor';
}

export function getCreditScoreColor(score: number): string {
  if (score >= 800) return 'text-green-600';
  if (score >= 700) return 'text-blue-600';
  if (score >= 600) return 'text-yellow-600';
  if (score >= 500) return 'text-orange-600';
  return 'text-red-600';
}

export function generateReferralCode(name: string, userId: number): string {
  const prefix = name.slice(0, 3).toUpperCase();
  return `CRED${prefix}${userId}`;
}
