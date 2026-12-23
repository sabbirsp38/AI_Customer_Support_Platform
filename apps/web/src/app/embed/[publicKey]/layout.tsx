import { Suspense, type ReactNode } from "react";

export default function EmbedLayout({ children }: { children: ReactNode }) {
  return <Suspense fallback={<p className="p-4 text-sm">Loading chat…</p>}>{children}</Suspense>;
}
