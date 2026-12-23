import { DataSettingsPage } from "@/features/settings/data-settings";

export default async function Page({ params }: { params: Promise<{ org: string }> }) {
  const { org } = await params;
  return <DataSettingsPage org={decodeURIComponent(org)} />;
}
