import { stopWalkTracking } from './walkTracking';
import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { api, Config, loadToken, saveToken, setUnauthorizedHandler, User } from './api';
import { registerPush } from './push';

type Ctx = {
  ready: boolean;
  user: User | null;
  kyc: string | null;
  config: Config | null;
  signIn: (token: string, user: User, kyc: string | null) => Promise<void>;
  signOut: () => Promise<void>;
  refresh: () => Promise<void>;
  reloadConfig: () => Promise<void>;
};

const AuthCtx = createContext<Ctx>(null as any);
export const useAuth = () => useContext(AuthCtx);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [ready, setReady] = useState(false);
  const [user, setUser] = useState<User | null>(null);
  const [kyc, setKyc] = useState<string | null>(null);
  const [config, setConfig] = useState<Config | null>(null);

  const reloadConfig = useCallback(async () => {
    try { setConfig(await api<Config>('/config')); } catch {}
  }, []);

  const refresh = useCallback(async () => {
    const r = await api<{ user: User; kyc_status: string | null }>('/me');
    setUser(r.user);
    setKyc(r.kyc_status);
  }, []);

  const signOut = useCallback(async () => {
    try { await api('/auth/logout', { method: 'POST' }); } catch {}
    stopWalkTracking();
    await saveToken(null);
    setUser(null);
    setKyc(null);
  }, []);

  useEffect(() => {
    setUnauthorizedHandler(() => { saveToken(null); setUser(null); });
    (async () => {
      await reloadConfig();
      if (await loadToken()) {
        try { await refresh(); registerPush(); } catch { /* token expired or offline */ }
      }
      setReady(true);
    })();
  }, []);

  const signIn = useCallback(async (token: string, u: User, k: string | null) => {
    await saveToken(token);
    setUser(u);
    setKyc(k);
    registerPush();
  }, []);

  const value = useMemo(() => ({ ready, user, kyc, config, signIn, signOut, refresh, reloadConfig }), [ready, user, kyc, config]);
  return <AuthCtx.Provider value={value}>{children}</AuthCtx.Provider>;
}
