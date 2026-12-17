import Constants from 'expo-constants';
import * as SecureStore from 'expo-secure-store';

export const API_URL: string = ((Constants.expoConfig?.extra as any)?.apiUrl || 'https://yourdomain.com').replace(/\/$/, '');
const TOKEN_KEY = 'pwc_token';

let token: string | null = null;
let onUnauthorized: (() => void) | null = null;

export async function loadToken() {
  token = await SecureStore.getItemAsync(TOKEN_KEY);
  return token;
}
export async function saveToken(t: string | null) {
  token = t;
  if (t) await SecureStore.setItemAsync(TOKEN_KEY, t);
  else await SecureStore.deleteItemAsync(TOKEN_KEY);
}
export function setUnauthorizedHandler(fn: () => void) {
  onUnauthorized = fn;
}

export class ApiError extends Error {
  status: number;
  constructor(message: string, status: number) {
    super(message);
    this.status = status;
  }
}

type Opts = { method?: 'GET' | 'POST' | 'DELETE'; body?: any; form?: FormData };

export async function api<T = any>(path: string, { method = 'GET', body, form }: Opts = {}): Promise<T> {
  const headers: Record<string, string> = { Accept: 'application/json' };
  if (token) headers.Authorization = `Bearer ${token}`;
  if (body && !form) headers['Content-Type'] = 'application/json';
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 25000);
  let res: Response;
  try {
    res = await fetch(`${API_URL}/api/v1${path}`, { method, headers, body: form ?? (body ? JSON.stringify(body) : undefined), signal: ctrl.signal });
  } catch (e) {
    throw new ApiError('No internet connection. Please try again.', 0);
  } finally {
    clearTimeout(timer);
  }
  let data: any = {};
  try {
    data = await res.json();
  } catch {}
  if (res.status === 401) {
    onUnauthorized?.();
    throw new ApiError('Please log in again.', 401);
  }
  if (!res.ok) {
    const first = data?.errors ? (Object.values(data.errors)[0] as string[])?.[0] : null;
    throw new ApiError(first || data?.message || 'Something went wrong. Try again.', res.status);
  }
  return data as T;
}

/** Builds a multipart file entry from an image-picker asset. */
export function fileField(uri: string, name = 'photo.jpg') {
  const ext = (uri.split('.').pop() || 'jpg').toLowerCase();
  return { uri, name, type: `image/${ext === 'png' ? 'png' : 'jpeg'}` } as any;
}

export const money = (v: number | string, cur = '₹') => {
  const n = Number(v || 0);
  return cur + (Number.isInteger(n) ? n.toLocaleString('en-IN') : n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
};

export type User = { id: number; name: string; initials: string; avatar: string | null; rating: number; reviews: number; role: 'owner' | 'walker'; phone?: string; email?: string | null; raw_name?: string | null };
export type Pet = { id: number; name: string; pet_type_id: number; type: string; emoji: string; breed: string | null; size: 'small' | 'medium' | 'large'; age: number | null; age_months?: number | null; age_label?: string | null; notes: string | null; photo: string | null; has_vaccine_certificate?: boolean; vaccine_uploaded_at?: string | null };
export type Booking = {
  code: string; type: 'instant' | 'scheduled'; status: string; status_label: string; payment_status: string;
  start_at: string; start_label: string; hours: number; area: string; pet: Pet; address: string | null; lat: number | null; lng: number | null;
  distance_km?: number;
  search?: { eta_minutes: number; eta_label: string; deadline: string; deadline_label: string; seconds_left: number; total_seconds: number; arrive_minutes: number | null } | null;
  instructions: string | null; hourly_rate: number; surge_multiplier: number; subtotal: number; tax: number; total: number; walker_earning: number;
  start_otp: string | null; owner: User & { phone?: string }; walker: (User & { phone?: string; lat?: number | null; lng?: number | null; location_at?: string | null }) | null;
  can_cancel: boolean; can_rate: boolean; started_at?: string | null; completed_at?: string | null; ratings: { from: string; stars: number; comment: string | null }[];
};
export type Config = {
  site_name: string; currency: string; support_phone: string | null; maps_key: string | null; cashfree_mode: 'sandbox' | 'production';
  min_hours: number; max_hours: number; days_ahead: number; instant_lead_minutes: number; free_cancel_hours: number; timezone: string;
  pet_types: { id: number; name: string; emoji: string }[]; areas: { id: number; name: string; city: string; pincode: string | null; lat: number | null; lng: number | null }[];
  otp_test_mode: boolean;
};

/** "8 months", "1 year", "2 years 3 months". */
export function ageLabel(p: { age?: number | null; age_months?: number | null; age_label?: string | null }): string | null {
  if (p.age_label) return p.age_label;
  if (p.age == null && p.age_months == null) return null;
  const y = p.age ?? 0, m = p.age_months ?? 0;
  if (!y && !m) return 'Under 1 month';
  return [y ? `${y} ${y === 1 ? 'year' : 'years'}` : '', m ? `${m} ${m === 1 ? 'month' : 'months'}` : ''].filter(Boolean).join(' ');
}
