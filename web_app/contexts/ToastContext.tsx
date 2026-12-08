'use client';

import { createContext, useCallback, useContext, useMemo, useState } from 'react';
import { IconCheck, IconAlert, IconInfo, IconX } from '@/components/Icons';

type ToastKind = 'success' | 'error' | 'info';

type ToastItem = {
  id: number;
  message: string;
  kind: ToastKind;
};

type ToastContextValue = {
  toast: (message: string, kind?: ToastKind) => void;
};

const ToastContext = createContext<ToastContextValue | undefined>(undefined);

export function ToastProvider({ children }: { children: React.ReactNode }) {
  const [items, setItems] = useState<ToastItem[]>([]);

  const dismiss = useCallback((id: number) => {
    setItems((prev) => prev.filter((item) => item.id !== id));
  }, []);

  const toast = useCallback(
    (message: string, kind: ToastKind = 'info') => {
      const id = Date.now() + Math.floor(Math.random() * 1000);
      setItems((prev) => [...prev.slice(-3), { id, message, kind }]);
      window.setTimeout(() => dismiss(id), 3600);
    },
    [dismiss]
  );

  const value = useMemo(() => ({ toast }), [toast]);

  return (
    <ToastContext.Provider value={value}>
      {children}
      <div className="jw-toast-stack" role="status" aria-live="polite">
        {items.map((item) => (
          <div key={item.id} className={`jw-toast jw-toast-${item.kind}`}>
            <span className="jw-toast-icon">
              {item.kind === 'success' ? (
                <IconCheck size={16} />
              ) : item.kind === 'error' ? (
                <IconAlert size={16} />
              ) : (
                <IconInfo size={16} />
              )}
            </span>
            <span className="jw-toast-text">{item.message}</span>
            <button
              type="button"
              className="jw-toast-close"
              onClick={() => dismiss(item.id)}
              aria-label="Dismiss notification"
            >
              <IconX size={14} />
            </button>
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  );
}

export function useToast() {
  const context = useContext(ToastContext);
  if (!context) {
    throw new Error('useToast must be used inside ToastProvider');
  }
  return context;
}
