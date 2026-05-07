
import { buscarEnScopus, buscarEnScienceDirect } from "./scopus-api.js";
import { buscarEnEBSCO } from "./ebsco-api.js";
import { buscarEnElibro } from "./elibro-api.js";

export async function buscarEnTodasLasAPIs(termino) {
  const [scopus, sciencedirect, ebsco, elibro] = await Promise.allSettled([
    buscarEnScopus(termino),
    buscarEnScienceDirect(termino),
    buscarEnEBSCO(termino),
    buscarEnElibro(termino)
  ]);
  
  return {
    scopus: scopus.status === "fulfilled" ? scopus.value : null,
    sciencedirect: sciencedirect.status === "fulfilled" ? sciencedirect.value : null,
    ebsco: ebsco.status === "fulfilled" ? ebsco.value : null,
    elibro: elibro.status === "fulfilled" ? elibro.value : null
  };
}
