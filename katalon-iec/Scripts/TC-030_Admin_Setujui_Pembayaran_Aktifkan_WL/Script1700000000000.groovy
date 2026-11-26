import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('admin', 'admin01', 'Admin@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/verifikasi-pembayaran')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_Verifikasi/heading_Verifikasi'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_Verifikasi/judul_Daftar_Pembayaran'))
if (WebUI.verifyElementPresent(findTestObject('Object Repository/Page_Admin_Verifikasi/btn_verifikasi_pertama'), 3, FailureHandling.OPTIONAL)) {
    WebUI.click(findTestObject('Object Repository/Page_Admin_Verifikasi/btn_verifikasi_pertama'))
    Helper.confirmModal()
    WebUI.verifyTextPresent('Pembayaran DP berhasil diverifikasi valid.', false)
}
WebUI.closeBrowser()
