import axios from 'axios';

const API_BASE_URL = 'http://localhost:8000/api';

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  timeout: 10000,
});

// Add auth token to requests
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Handle auth errors
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('token');
      localStorage.removeItem('user');
      window.location.href = '/login';
    }
    return Promise.reject(error);
  }
);

// Auth APIs
export const auth = {
  register: (data: any) => api.post('/register', data),
  login: (data: any) => api.post('/login', data),
  logout: () => api.post('/logout'),
  profile: () => api.get('/profile'),
  updateProfile: (data: any) => api.put('/profile', data),
  sendOtp: (data: any) => api.post('/send-otp', data),
  verifyOtp: (data: any) => api.post('/verify-otp', data),
};

// KYC APIs
export const kyc = {
  submit: (data: FormData) => api.post('/kyc/submit', data, {
    headers: { 'Content-Type': 'multipart/form-data' },
  }),
  status: () => api.get('/kyc/status'),
};

// Loan APIs
export const loans = {
  apply: (data: any) => api.post('/loans/apply', data),
  getAll: () => api.get('/loans'),
  getById: (id: string) => api.get(`/loans/${id}`),
  checkEligibility: () => api.get('/loans/eligibility/check'),
};

// Wallet APIs
export const wallet = {
  getBalance: () => api.get('/wallet/balance'),
  getTransactions: () => api.get('/wallet/transactions'),
  payEmi: (data: any) => api.post('/wallet/pay-emi', data),
  getEmiSchedule: () => api.get('/wallet/emi-schedule'),
  getOverdueEmis: () => api.get('/wallet/overdue-emis'),
};

// EMI Calculator
export const calculator = {
  calculate: (data: any) => api.post('/calculate-emi', data),
};

// Chat APIs
export const chat = {
  send: (data: any) => api.post('/chat/send', data),
  getHistory: () => api.get('/chat/history'),
};

// Referral APIs
export const referral = {
  getCode: () => api.get('/referral/code'),
  getReferrals: () => api.get('/referrals'),
  claimBonus: (data: any) => api.post('/referral/claim', data),
};

// Admin APIs
export const admin = {
  getDashboard: () => api.get('/admin/dashboard'),
  getUsers: (params?: any) => api.get('/admin/users', { params }),
  getUserDetails: (id: string) => api.get(`/admin/users/${id}`),
  getPendingKyc: () => api.get('/admin/kyc/pending'),
  reviewKyc: (id: string, data: any) => api.put(`/admin/kyc/${id}/review`, data),
  getLoans: (params?: any) => api.get('/admin/loans', { params }),
  updateLoanStatus: (id: string, data: any) => api.put(`/admin/loans/${id}/status`, data),
  getFraudReport: () => api.get('/admin/fraud-report'),
};

export default api;
