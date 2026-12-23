"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { cn } from "@/lib/utils";

const tabs = [
  { slug: "knowledge", label: "Knowledge" },
  { slug: "playground", label: "Playground" },
  { slug: "appearance", label: "Appearance" },
  { slug: "install", label: "Install" },
];

export function BotNav({ org, botId }: { org: string; botId: string }) {
  const pathname = usePathname();
  return (
    <nav aria-label="Bot sections" className="mb-6 flex flex-wrap gap-2">
      {tabs.map((tab) => {
        const href = `/${org}/bots/${botId}/${tab.slug}`;
        const active = pathname === href;
        return (
          <Link
            key={tab.slug}
            href={href}
            className={cn("rounded-md px-3 py-1.5 text-sm", active ? "bg-muted font-medium" : "text-muted-foreground hover:bg-muted")}
          >
            {tab.label}
          </Link>
        );
      })}
    </nav>
  );
}
