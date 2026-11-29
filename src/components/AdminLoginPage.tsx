import React, { useState } from 'react';
import { Lock, User, Eye, EyeOff, ArrowLeft, LogIn, AlertCircle, ShieldCheck, AtSign } from 'lucide-react';
import { CAFE_INFO } from '../data/menuData';
import { ADMIN_CREDENTIALS } from '../utils/store';
import { WbLogo } from './WbLogo';

interface AdminLoginPageProps {
  onLogin: (username: string, password: string) => boolean;
  onSuccess: () => void;
  onBackToCatalog: () => void;
}

export const AdminLoginPage: React.FC<AdminLoginPageProps> = ({
  onLogin,
  onSuccess,
  onBackToCatalog,
}) => {
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [error, setError] = useState('');

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    if (!username.trim() || !password) {
      setError('Username dan password wajib diisi.');
      return;
    }
    const ok = onLogin(username, password);
    if (ok) {
      onSuccess();
    } else {
      setError('Username atau password salah. Silakan periksa kembali.');
    }
  };

  return (
    <div className="w-full flex-1 bg-[#0b0b0d] text-zinc-100 flex flex-col items-center justify-center p-4 relative overflow-hidden">
      {/* Subtle WB Yellow Radial Glow */}
      <div
        className="absolute inset-0 pointer-events-none"
        style={{
          background:
            'radial-gradient(circle at 50% 22%, rgba(250, 204, 21, 0.14) 0%, rgba(11, 11, 13, 0) 60%)',
        }}
      />

      <div className="w-full max-w-md space-y-4 relative z-10 min-w-0">
        <button
          type="button"
          onClick={onBackToCatalog}
          className="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-400 hover:text-yellow-400 transition-colors"
        >
          <ArrowLeft className="w-4 h-4" />
          <span>Kembali ke Katalog Menu</span>
        </button>

        <div className="bg-[#141418] border border-yellow-400/25 rounded-3xl p-5 @xl:p-8 shadow-2xl shadow-black/70 space-y-5 relative overflow-hidden">
          <div className="h-1 w-full bg-gradient-to-r from-yellow-500 via-yellow-300 to-yellow-500 absolute top-0 left-0 right-0" />

          {/* Logo & Brand */}
          <div className="text-center space-y-3 pt-1">
            <div className="flex justify-center">
              <WbLogo size="lg" showBadgeText={true} />
            </div>

            <div>
              <div className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-yellow-400/15 border border-yellow-400/35 text-yellow-400 text-[10px] font-bold uppercase tracking-wider mb-1.5">
                <ShieldCheck className="w-3 h-3" />
                <span>Portal Admin WB</span>
              </div>
              <h1 className="text-xl font-extrabold text-white font-display tracking-tight">
                {CAFE_INFO.name}
              </h1>
              <p className="text-xs font-semibold text-yellow-400 inline-flex items-center gap-0.5 mt-0.5">
                <AtSign className="w-3 h-3" />
                <span>{CAFE_INFO.handle}</span>
              </p>
              <p className="text-[11px] text-zinc-400 mt-1">{CAFE_INFO.address}</p>
            </div>
          </div>

          {error && (
            <div className="p-3 rounded-xl bg-rose-950/60 border border-rose-500/40 text-rose-200 text-xs flex items-center gap-2">
              <AlertCircle className="w-4 h-4 text-rose-400 shrink-0" />
              <span>{error}</span>
            </div>
          )}

          <form onSubmit={handleSubmit} className="space-y-3.5">
            <div>
              <label className="text-xs font-semibold text-zinc-300 block mb-1.5">
                Username
              </label>
              <div className="relative">
                <User className="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-yellow-400/80" />
                <input
                  type="text"
                  value={username}
                  onChange={(e) => setUsername(e.target.value)}
                  placeholder="Masukkan username admin"
                  autoComplete="username"
                  className="w-full pl-10 pr-4 py-2.5 bg-[#0b0b0d] border border-zinc-800 focus:border-yellow-400 rounded-xl text-sm text-white placeholder-zinc-500 focus:outline-none transition-colors"
                />
              </div>
            </div>

            <div>
              <label className="text-xs font-semibold text-zinc-300 block mb-1.5">
                Password
              </label>
              <div className="relative">
                <Lock className="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-yellow-400/80" />
                <input
                  type={showPassword ? 'text' : 'password'}
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="Masukkan password"
                  autoComplete="current-password"
                  className="w-full pl-10 pr-10 py-2.5 bg-[#0b0b0d] border border-zinc-800 focus:border-yellow-400 rounded-xl text-sm text-white placeholder-zinc-500 focus:outline-none transition-colors"
                />
                <button
                  type="button"
                  onClick={() => setShowPassword((prev) => !prev)}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-500 hover:text-yellow-400"
                  aria-label="Toggle password visibility"
                >
                  {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                </button>
              </div>
            </div>

            <button
              type="submit"
              className="w-full py-3 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-zinc-950 font-extrabold text-sm flex items-center justify-center gap-2 shadow-lg shadow-yellow-400/20 transition-all active:scale-[0.99]"
            >
              <LogIn className="w-4 h-4" />
              <span>Masuk ke Dashboard Admin</span>
            </button>
          </form>

          <div className="p-3 rounded-xl bg-[#0b0b0d] border border-yellow-400/20 text-[11px] text-zinc-400 space-y-1">
            <span className="text-yellow-400 font-bold block">Akun Pengelola WBFC:</span>
            <div className="flex flex-wrap items-center justify-between gap-2 font-mono">
              <span>
                User: <strong className="text-zinc-100">{ADMIN_CREDENTIALS.username}</strong>
              </span>
              <span>
                Pass: <strong className="text-zinc-100">{ADMIN_CREDENTIALS.password}</strong>
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};
