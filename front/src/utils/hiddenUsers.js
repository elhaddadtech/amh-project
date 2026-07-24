/** Compte super_admin technique : masqué de la liste « Utilisateurs ». */
export const SUPER_ADMIN_ONLY_EMAIL = 'a.elhaddad@uca.ac.ma'

export function isSuperAdminOnlyUser(user) {
  if (!user) return false
  return (
    String(user.role || '') === 'super_admin' &&
    String(user.email || '').toLowerCase() === SUPER_ADMIN_ONLY_EMAIL
  )
}

/** Exclut les comptes masqués de l'affichage liste utilisateurs. */
export function filterVisibleUsers(users) {
  if (!Array.isArray(users)) return []
  return users.filter((u) => !isSuperAdminOnlyUser(u))
}
