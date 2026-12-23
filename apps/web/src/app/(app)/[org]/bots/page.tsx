import type { Metadata } from "next";
import { BotsPage } from "@/features/bots/bots";

export const metadata: Metadata = { title: "Bots" };

export default async function Page({ params }: { params: Promise<{ org: string }> }) {
  const { org } = await params;
  return <BotsPage org={decodeURIComponent(org)} />;
}
