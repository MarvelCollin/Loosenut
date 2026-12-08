import { writeFile, mkdir } from 'node:fs/promises';
import { existsSync } from 'node:fs';

const out = new URL('../media-src/', import.meta.url);
const files = {
  'workshop-stand': 'Bike_workshop_-_bicycle_repair_shop.jpg',
  'truing-stand': 'Bicycle_wheel_truing_stand.jpg',
  'fixed-flat': 'Fixed_flat.JPG',
  'cassette': 'Close_up_seven_speed_gear.jpg',
  'ebike': 'LACMTA_Bike_Share_electric_bicycle_-_drive_side.jpg',
  'disc-brake': 'Shimano_Ultegra_bicycle_disc_brake_(2015)_-_02.jpg',
  'poster-stearns': 'Ride_a_Stearns_and_be_content,_bicycle_advertising_poster,_1896.jpg',
  'poster-falcon': 'Falcon._The_Franco-American_bicycle_C°_affiche_(Autre_modèle),_Pal.jpg',
  'poster-outing': 'Outing,_special_bicycle_number._June_LCCN2015645780.jpg',
  'davis-bikes': 'Bicycles,_UC_Davis.jpg',
  'davis-rack': 'Davis_Bike_Rack.jpg',
  'old-workshop': 'Zweiradmechanikerwerkstatt_-_Deutsches_Museum_Verkehrszentrum.JPG',
  'workbench': 'Bicycle_repair_shop_-_bike_parts_on_work_bench.jpg',
  'wheel-build': 'Mostly_built_wheel_on_a_truing_stand.jpg',
};

const strip = (html = '') => html.replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim();
const ua = { 'User-Agent': 'portfolio-demo-media-fetch/1.0' };
await mkdir(out, { recursive: true });
const credits = {};

for (const [slug, title] of Object.entries(files)) {
  const api = `https://commons.wikimedia.org/w/api.php?action=query&format=json&prop=imageinfo&iiprop=url|extmetadata|size&iiurlwidth=1600&titles=${encodeURIComponent('File:' + title)}`;
  const data = await (await fetch(api, { headers: ua })).json();
  const page = Object.values(data.query.pages)[0];
  const info = page.imageinfo[0];
  const meta = info.extmetadata;
  const file = new URL(`${slug}.jpg`, out);
  if (!existsSync(file)) {
    const res = await fetch(info.thumburl, { headers: ua });
    await writeFile(file, Buffer.from(await res.arrayBuffer()));
  }
  credits[slug] = {
    title: strip(meta.ObjectName?.value) || title.replace(/_/g, ' ').replace(/\.\w+$/, ''),
    creator: strip(meta.Artist?.value) || 'Unknown',
    licence: strip(meta.LicenseShortName?.value),
    licenceUrl: meta.LicenseUrl?.value || '',
    source: info.descriptionurl,
    width: info.thumbwidth,
    height: info.thumbheight,
  };
  console.log(slug, credits[slug].licence, credits[slug].creator, `${info.thumbwidth}x${info.thumbheight}`);
}
await writeFile(new URL('credits.json', out), JSON.stringify(credits, null, 2));
