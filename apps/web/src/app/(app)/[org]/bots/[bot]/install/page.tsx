import { InstallPage } from "@/features/bots/install";

export default async function Page({ params }: { params: Promise<{ org: string; bot: string }> }) {
  const { org, bot } = await params;
  return <InstallPage org={decodeURIComponent(org)} botId={decodeURIComponent(bot)} />;
}
