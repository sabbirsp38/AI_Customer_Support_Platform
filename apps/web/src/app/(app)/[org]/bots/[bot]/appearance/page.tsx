import { AppearancePage } from "@/features/bots/appearance";

export default async function Page({ params }: { params: Promise<{ org: string; bot: string }> }) {
  const { org, bot } = await params;
  return <AppearancePage org={decodeURIComponent(org)} botId={decodeURIComponent(bot)} />;
}
