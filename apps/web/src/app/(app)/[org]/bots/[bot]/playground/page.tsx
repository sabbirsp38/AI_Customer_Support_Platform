import { PlaygroundPage } from "@/features/bots/playground";

export default async function Page({ params }: { params: Promise<{ org: string; bot: string }> }) {
  const { org, bot } = await params;
  return <PlaygroundPage org={decodeURIComponent(org)} botId={decodeURIComponent(bot)} />;
}
