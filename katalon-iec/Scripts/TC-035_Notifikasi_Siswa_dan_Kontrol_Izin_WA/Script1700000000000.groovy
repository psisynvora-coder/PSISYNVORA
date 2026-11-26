import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/siswa/notifikasi')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Notifikasi/heading_Notifikasi'))
WebUI.click(findTestObject('Object Repository/Page_Siswa_Notifikasi/tab_Pendaftaran'))
WebUI.click(findTestObject('Object Repository/Page_Siswa_Notifikasi/tab_Antrean'))
WebUI.click(findTestObject('Object Repository/Page_Siswa_Notifikasi/tab_Penempatan'))
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Siswa_Notifikasi/btn_Aktifkan_Persetujuan_WA'), 3, FailureHandling.OPTIONAL)) {
    WebUI.click(findTestObject('Object Repository/Page_Siswa_Notifikasi/btn_Aktifkan_Persetujuan_WA'))
    WebUI.delay(1)
    WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Notifikasi/btn_Cabut_Persetujuan_WA'))
}
WebUI.closeBrowser()
